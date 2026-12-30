<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NewsStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\News;
use App\Models\OrganizationalUnit;
use App\Models\User;
use App\Support\NewsContentSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', News::class);

        $availableCategories = $this->categoriesVisibleTo($request->user());
        $statusCounts = News::query()
            ->visibleTo($request->user())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', Rule::in(array_column(NewsStatus::cases(), 'value'))],
        ]);

        $categoryFilter = $validated['category'] ?? null;
        if ($categoryFilter !== null && $categoryFilter !== 'none'
            && (! ctype_digit($categoryFilter) || ! $availableCategories->contains('id', (int) $categoryFilter))) {
            throw ValidationException::withMessages(['category' => 'Kategori yang dipilih tidak tersedia.']);
        }

        $news = News::query()
            ->visibleTo($request->user())
            ->with(['category:id,name', 'user:id,name', 'organizationalUnit:id,name'])
            ->when($validated['search'] ?? null, fn (Builder $query, string $search) => $query->where('title', 'like', '%'.$search.'%'))
            ->when($categoryFilter === 'none', fn (Builder $query) => $query->whereNull('category_id'))
            ->when($categoryFilter !== null && $categoryFilter !== 'none', fn (Builder $query) => $query->where('category_id', (int) $categoryFilter))
            ->when($validated['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.news.index', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Berita',
            'news' => $news,
            'categories' => $availableCategories,
            'filters' => $validated,
            'statistics' => [
                'draft' => (int) ($statusCounts[NewsStatus::Draft->value] ?? 0),
                'published' => (int) ($statusCounts[NewsStatus::Published->value] ?? 0),
                'archived' => (int) ($statusCounts[NewsStatus::Archived->value] ?? 0),
            ],
        ]);
    }

    public function create(Request $request, NewsContentSanitizer $sanitizer): View
    {
        Gate::authorize('create', News::class);
        $unit = $this->unitForCreation($request->user());
        $news = new News(['organizational_unit_id' => $unit->getKey(), 'status' => NewsStatus::Draft]);

        return view('admin.news.form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Tambah Berita',
            'news' => $news,
            'categories' => Category::query()
                ->forUnit($unit)
                ->active()
                ->orderBy('name')
                ->get(['id', 'name']),
            'formAction' => route('admin.news.store'),
            'method' => 'POST',
            'editorContent' => $sanitizer->sanitize((string) old('content', '')),
            'canPublish' => Gate::allows('publish', $news),
            'canArchive' => Gate::allows('archive', $news),
            'publishedAtValue' => old('published_at', now(config('app.timezone'))->format('Y-m-d\\TH:i')),
        ]);
    }

    public function store(Request $request, NewsContentSanitizer $sanitizer): RedirectResponse
    {
        Gate::authorize('create', News::class);
        $unit = $this->unitForCreation($request->user());
        $validated = $this->validateNews($request, $unit, $sanitizer);

        $news = new News;
        $news->organizational_unit_id = $unit->getKey();
        $news->user_id = $request->user()->getKey();
        $news->title = $validated['title'];
        $news->slug = $this->uniqueSlug($validated['title']);
        $news->category_id = $validated['category_id'] ?? null;
        $news->excerpt = $validated['excerpt'] ?? null;
        $news->content = $validated['content'];
        $news->author_name = $validated['author_name'] ?? null;
        $news->status = NewsStatus::from($validated['status']);
        $this->authorizeStatusAction($news->status, $news);
        $news->published_at = $news->status === NewsStatus::Published
            ? $this->publicationDate($validated['published_at'] ?? null)
            : null;

        $newImagePath = $this->storeImage($request->file('featured_image'));
        $news->featured_image_path = $newImagePath;

        try {
            $news->save();
        } catch (Throwable $exception) {
            $this->deleteManagedImage($newImagePath);
            throw $exception;
        }

        $message = match ($news->status) {
            NewsStatus::Draft => 'Berita berhasil disimpan sebagai draf.',
            NewsStatus::Published => 'Berita berhasil diterbitkan.',
            NewsStatus::Archived => 'Berita berhasil diarsipkan.',
        };

        return redirect()->route('admin.news.index')->with('status', $message);
    }

    public function show(Request $request, News $news, NewsContentSanitizer $sanitizer): View
    {
        Gate::authorize('view', $news);
        $news->load(['category:id,name', 'user:id,name', 'organizationalUnit:id,name']);

        return view('admin.news.show', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Detail Berita',
            'news' => $news,
            'contentHtml' => $sanitizer->sanitize((string) $news->content),
        ]);
    }

    public function edit(Request $request, News $news, NewsContentSanitizer $sanitizer): View
    {
        Gate::authorize('update', $news);
        $news->load(['category:id,name', 'user:id,name', 'organizationalUnit:id,name']);

        return view('admin.news.form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Edit Berita',
            'news' => $news,
            'categories' => Category::query()
                ->forUnit($news->organizational_unit_id)
                ->where(function (Builder $query) use ($news) {
                    $query->active()
                        ->orWhere('id', $news->category_id);
                })
                ->orderBy('name')
                ->get(['id', 'name']),
            'formAction' => route('admin.news.update', $news),
            'method' => 'PUT',
            'editorContent' => $sanitizer->sanitize((string) old('content', $news->content)),
            'canPublish' => Gate::allows('publish', $news),
            'canArchive' => Gate::allows('archive', $news),
            'publishedAtValue' => old(
                'published_at',
                $news->published_at?->copy()->timezone(config('app.timezone'))->format('Y-m-d\\TH:i')
                    ?? now(config('app.timezone'))->format('Y-m-d\\TH:i'),
            ),
        ]);
    }

    public function update(Request $request, News $news, NewsContentSanitizer $sanitizer): RedirectResponse
    {
        Gate::authorize('update', $news);
        $unit = OrganizationalUnit::query()->findOrFail($news->organizational_unit_id);
        $validated = $this->validateNews($request, $unit, $sanitizer);

        $news->title = $validated['title'];
        $news->category_id = $validated['category_id'] ?? null;
        $news->excerpt = $validated['excerpt'] ?? null;
        $news->content = $validated['content'];
        $news->author_name = $validated['author_name'] ?? null;
        $originalStatus = $news->status;
        $newStatus = NewsStatus::from($validated['status']);
        $publicationDateSubmitted = $request->exists('published_at');
        if ($newStatus !== $news->status
            || ($newStatus === NewsStatus::Published && ($news->published_at === null || $publicationDateSubmitted))) {
            $this->authorizeStatusAction($newStatus, $news);
        }
        $news->status = $newStatus;
        if ($news->status === NewsStatus::Published) {
            if ($publicationDateSubmitted) {
                $news->published_at = $this->publicationDate($validated['published_at'] ?? null);
            } elseif ($news->published_at === null) {
                $news->published_at = now();
            }
        }
        if ($news->status === NewsStatus::Draft) {
            $news->published_at = null;
        }

        $newImagePath = $this->storeImage($request->file('featured_image'));
        if ($newImagePath !== null) {
            $news->featured_image_path = $newImagePath;
        }

        try {
            $news->save();
        } catch (Throwable $exception) {
            $this->deleteManagedImage($newImagePath);
            throw $exception;
        }

        $message = $news->status !== $originalStatus
            ? match ($news->status) {
                NewsStatus::Published => 'Berita berhasil diterbitkan.',
                NewsStatus::Archived => 'Berita berhasil diarsipkan.',
                NewsStatus::Draft => 'Berita berhasil diperbarui.',
            }
        : 'Berita berhasil diperbarui.';

        return redirect()->route('admin.news.index')->with('status', $message);
    }

    public function destroy(News $news): RedirectResponse
    {
        Gate::authorize('delete', $news);
        $news->delete();

        return redirect()->route('admin.news.index')->with('status', 'Berita berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validateNews(Request $request, OrganizationalUnit $unit, NewsContentSanitizer $sanitizer): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'excerpt' => ['nullable', 'string', 'max:16000'],
            'content' => ['required', 'string'],
            'published_at' => ['nullable', 'date'],
            'author_name' => ['nullable', 'string', 'max:255'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status' => ['required', Rule::in(array_column(NewsStatus::cases(), 'value'))],
        ]);

        if (! empty($validated['category_id'])) {
            $category = Category::query()
                ->forUnit($unit)
                ->whereKey($validated['category_id'])
                ->first();

            if (! $category) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori harus umum atau berasal dari unit organisasi berita yang sama.',
                ]);
            }

            $currentCategoryId = $request->route('news')?->category_id;

            if (! $category->is_active && (int) $currentCategoryId !== (int) $category->getKey()) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori tersebut sudah nonaktif dan tidak dapat dipilih untuk berita baru.',
                ]);
            }
        }

        $validated['content'] = $sanitizer->sanitize($validated['content']);
        $plainContent = html_entity_decode(strip_tags($validated['content']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('/[^\\s\\x{00A0}]/u', $plainContent) !== 1) {
            throw ValidationException::withMessages(['content' => 'Isi berita wajib diisi dengan teks.']);
        }

        return $validated;
    }

    private function publicationDate(?string $value): Carbon
    {
        if ($value === null || $value === '') {
            return now();
        }

        return Carbon::parse($value, config('app.timezone'))->utc();
    }

    private function unitForCreation(User $user): OrganizationalUnit
    {
        $unit = $user->organizationalUnit;

        abort_unless(
            $unit instanceof OrganizationalUnit
                && $unit->is_active
                && $user->canAccessOrganizationalUnit($unit),
            403,
        );

        return $unit;
    }

    private function uniqueSlug(string $title): string
    {
        $baseSlug = Str::substr(Str::slug($title) ?: 'berita', 0, 240);
        $slug = $baseSlug;
        $suffix = 2;

        while (News::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }

    private function storeImage(?UploadedFile $image): ?string
    {
        return $image?->storePublicly('news', 'public');
    }

    private function authorizeStatusAction(NewsStatus $status, News $news): void
    {
        if ($status === NewsStatus::Published) {
            Gate::authorize('publish', $news);
        } elseif ($status === NewsStatus::Archived) {
            Gate::authorize('archive', $news);
        }
    }

    private function deleteManagedImage(?string $path): void
    {
        if ($path !== null && preg_match('#\Anews/[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp)\z#i', $path) === 1) {
            Storage::disk('public')->delete($path);
        }
    }

    /** @return Collection<int, Category> */
    private function categoriesVisibleTo(User $user)
    {
        $unitIds = OrganizationalUnit::query()->visibleTo($user)->select('id');

        return Category::query()
            ->where(fn (Builder $query) => $query->whereNull('organizational_unit_id')
                ->orWhereIn('organizational_unit_id', $unitIds))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /** @return array{name: string, initials: string, role: string, unit: string} */
    private function identity(User $user): array
    {
        $user->loadMissing(['roles.permissions', 'organizationalUnit']);
        $nameParts = collect(preg_split('/\s+/', trim($user->name)) ?: [])->filter();
        $initials = $nameParts->take(2)->map(fn (string $part) => mb_substr($part, 0, 1))->implode('');

        return [
            'name' => $user->name,
            'initials' => mb_strtoupper($initials),
            'role' => $user->hasRole('super-admin') ? 'Super Admin' : ($user->hasRole('admin-pc') ? 'Admin PC' : 'Administrator'),
            'unit' => $user->canViewAllOrganizationalUnits() ? 'Cakupan global' : ($user->organizationalUnit?->name ?? 'Unit organisasi belum ditentukan'),
        ];
    }
}
