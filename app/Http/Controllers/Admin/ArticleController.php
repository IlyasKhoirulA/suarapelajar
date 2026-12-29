<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleType;
use App\Models\OrganizationalUnit;
use App\Models\User;
use App\Support\NewsContentSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Article::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'integer'],
            'type' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_column(ArticleStatus::cases(), 'value'))],
        ]);
        $user = $request->user();
        $unitIds = OrganizationalUnit::query()->visibleTo($user)->select('id');
        $categories = $this->visibleTaxonomies(ArticleCategory::class, $unitIds);
        $types = $this->visibleTaxonomies(ArticleType::class, $unitIds);

        if (isset($filters['category']) && ! (clone $categories)->whereKey($filters['category'])->exists()) {
            throw ValidationException::withMessages(['category' => 'Kategori yang dipilih tidak tersedia.']);
        }
        if (isset($filters['type']) && ! (clone $types)->whereKey($filters['type'])->exists()) {
            throw ValidationException::withMessages(['type' => 'Jenis artikel yang dipilih tidak tersedia.']);
        }

        $articles = Article::query()
            ->visibleTo($user)
            ->with(['articleCategory:id,name', 'articleType:id,name', 'user:id,name', 'organizationalUnit:id,name'])
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where('title', 'like', '%'.$search.'%'))
            ->when(isset($filters['category']), fn (Builder $query) => $query->where('article_category_id', $filters['category']))
            ->when(isset($filters['type']), fn (Builder $query) => $query->where('article_type_id', $filters['type']))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.articles.index', [
            'identity' => $this->identity($user),
            'pageTitle' => 'Artikel',
            'articles' => $articles,
            'categories' => $categories->orderBy('name')->get(['id', 'name']),
            'types' => $types->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request, NewsContentSanitizer $sanitizer): View
    {
        Gate::authorize('create', Article::class);
        $unit = $this->unitForCreation($request->user());
        $article = new Article([
            'organizational_unit_id' => $unit->getKey(),
            'status' => ArticleStatus::Draft,
        ]);

        return $this->formView($request, $article, $unit, $sanitizer, 'Tambah Artikel');
    }

    public function store(Request $request, NewsContentSanitizer $sanitizer): RedirectResponse
    {
        Gate::authorize('create', Article::class);
        $base = $this->validateBase($request, null);
        $unit = $this->unitForCreation($request->user(), $base['organizational_unit_id'] ?? null);
        $validated = $this->validateRelations($base, $unit, null);
        $status = ArticleStatus::from($validated['status']);
        $article = new Article;
        $article->organizational_unit_id = $unit->getKey();
        $article->user_id = $request->user()->getKey();
        $article->title = $validated['title'];
        $article->slug = $this->uniqueSlug($validated['title']);
        $article->article_category_id = $validated['article_category_id'] ?? null;
        $article->article_type_id = $validated['article_type_id'] ?? null;
        $article->excerpt = $validated['excerpt'] ?? null;
        $article->content = $validated['content'];
        $article->author_name = $validated['author_name'] ?? null;
        $article->status = $status;
        $article->published_at = $this->publicationDateForCreate($status, $validated['published_at'] ?? null, $article);

        $newImagePath = $this->storeImage($request->file('featured_image'));
        $article->featured_image_path = $newImagePath;

        try {
            $article->save();
        } catch (Throwable $exception) {
            $this->deleteManagedImage($newImagePath);
            throw $exception;
        }

        return redirect()->route('admin.articles.index')->with('status', $this->createdMessage($status));
    }

    public function show(Request $request, int $article, NewsContentSanitizer $sanitizer): View
    {
        return $this->detailView($request, $article, $sanitizer, false);
    }

    public function preview(Request $request, int $article, NewsContentSanitizer $sanitizer): View
    {
        return $this->detailView($request, $article, $sanitizer, true);
    }

    public function edit(Request $request, int $article, NewsContentSanitizer $sanitizer): View
    {
        $record = $this->findVisibleArticle($request->user(), $article);
        Gate::authorize('update', $record);
        $unit = OrganizationalUnit::query()->findOrFail($record->organizational_unit_id);
        $record->load(['articleCategory:id,name,is_active', 'articleType:id,name,is_active', 'organizationalUnit:id,name']);

        return $this->formView($request, $record, $unit, $sanitizer, 'Edit Artikel');
    }

    public function update(Request $request, int $article, NewsContentSanitizer $sanitizer): RedirectResponse
    {
        $record = $this->findVisibleArticle($request->user(), $article);
        Gate::authorize('update', $record);
        $base = $this->validateBase($request, $record);
        $unit = OrganizationalUnit::query()->findOrFail($record->organizational_unit_id);
        $validated = $this->validateRelations($base, $unit, $record);
        $originalStatus = $record->status;
        $newStatus = ArticleStatus::from($validated['status']);
        $submittedPublicationDate = $newStatus === ArticleStatus::Published
            && $request->exists('published_at');
        $publicationDate = $submittedPublicationDate
            ? $this->publicationDate($validated['published_at'] ?? null)
            : $record->published_at;
        $publicationDateChanged = $submittedPublicationDate
            && $this->dateValue($publicationDate) !== $this->dateValue($record->published_at);

        $this->authorizeStatusChange($record, $newStatus, $publicationDateChanged);
        $record->title = $validated['title'];
        $requestedSlug = trim((string) ($validated['slug'] ?? ''));
        if ($requestedSlug !== '') {
            $nextSlug = Str::slug($requestedSlug);
            if ($record->has_been_published && $nextSlug !== $record->slug) {
                throw ValidationException::withMessages(['slug' => 'Slug artikel tidak dapat diubah setelah artikel diterbitkan.']);
            }
            $record->slug = $nextSlug;
        }
        $record->article_category_id = $validated['article_category_id'] ?? null;
        $record->article_type_id = $validated['article_type_id'] ?? null;
        $record->excerpt = $validated['excerpt'] ?? null;
        $record->content = $validated['content'];
        $record->author_name = $validated['author_name'] ?? null;
        $record->status = $newStatus;

        if ($newStatus === ArticleStatus::Published) {
            if ($submittedPublicationDate && $publicationDateChanged) {
                $record->published_at = $publicationDate;
            } elseif ($record->published_at === null) {
                $record->published_at = now();
            }
        }

        $newImagePath = $this->storeImage($request->file('featured_image'));
        if ($newImagePath !== null) {
            $record->featured_image_path = $newImagePath;
        }

        try {
            $record->save();
        } catch (Throwable $exception) {
            $this->deleteManagedImage($newImagePath);
            throw $exception;
        }

        $message = $newStatus !== $originalStatus
            ? match ($newStatus) {
                ArticleStatus::Published => 'Artikel berhasil diterbitkan.',
                ArticleStatus::Archived => 'Artikel berhasil diarsipkan.',
                ArticleStatus::Draft => 'Artikel berhasil diperbarui.',
            }
        : 'Artikel berhasil diperbarui.';

        return redirect()->route('admin.articles.index')->with('status', $message);
    }

    public function destroy(Request $request, int $article): RedirectResponse
    {
        $record = $this->findVisibleArticle($request->user(), $article);
        Gate::authorize('delete', $record);
        $record->delete();

        return redirect()->route('admin.articles.index')->with('status', 'Artikel berhasil dihapus.');
    }

    private function detailView(Request $request, int $article, NewsContentSanitizer $sanitizer, bool $preview): View
    {
        $record = $this->findVisibleArticle($request->user(), $article);
        Gate::authorize('view', $record);
        $record->load(['articleCategory:id,name', 'articleType:id,name', 'user:id,name', 'organizationalUnit:id,name']);

        return view('admin.articles.show', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => $preview ? 'Pratinjau Artikel' : 'Detail Artikel',
            'article' => $record,
            'contentHtml' => $sanitizer->sanitize((string) $record->content),
            'isPreview' => $preview,
        ]);
    }

    private function formView(Request $request, Article $article, OrganizationalUnit $unit, NewsContentSanitizer $sanitizer, string $pageTitle): View
    {
        $canPublish = Gate::allows('publish', $article);
        $canArchive = Gate::allows('archive', $article);
        $status = $article->status instanceof ArticleStatus ? $article->status : ArticleStatus::tryFrom((string) $article->status);
        $oldContent = old('content', $article->content);

        return view('admin.articles.form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => $pageTitle,
            'article' => $article,
            'unit' => $unit,
            'categories' => $this->availableCategories($unit, $article),
            'types' => $this->availableTypes($unit, $article),
            'units' => $request->user()->canViewAllOrganizationalUnits()
                ? OrganizationalUnit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'type'])
                : collect(),
            'canChooseUnit' => $request->user()->canViewAllOrganizationalUnits() && ! $article->exists,
            'canPublish' => $canPublish,
            'canArchive' => $canArchive,
            'currentStatus' => $status?->value ?? ArticleStatus::Draft->value,
            'formAction' => $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store'),
            'method' => $article->exists ? 'PUT' : 'POST',
            'editorContent' => $sanitizer->sanitize((string) $oldContent),
            'publishedAtValue' => old(
                'published_at',
                $article->published_at?->copy()->timezone(config('app.timezone'))->format('Y-m-d\\TH:i')
                    ?? now(config('app.timezone'))->format('Y-m-d\\TH:i'),
            ),
        ]);
    }

    /** @return array<string, mixed> */
    private function validateBase(Request $request, ?Article $article): array
    {
        $input = $request->all();
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'article_category_id' => ['nullable', 'integer', Rule::exists('article_categories', 'id')],
            'article_type_id' => ['nullable', 'integer', Rule::exists('article_types', 'id')],
            'excerpt' => ['nullable', 'string', 'max:16000'],
            'content' => ['required', 'string'],
            'author_name' => ['nullable', 'string', 'max:255'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'status' => ['required', Rule::in(array_column(ArticleStatus::cases(), 'value'))],
        ];

        if ($article === null && $request->user()->hasRole('super-admin')) {
            $rules['organizational_unit_id'] = ['required', 'integer', Rule::exists('organizational_units', 'id')];
        }

        if ($article !== null) {
            $input['slug'] = $request->input('slug');
            $rules['slug'] = [
                'nullable', 'string', 'max:255',
                Rule::unique('articles', 'slug')->ignore($article->getKey()),
            ];
        }

        if ($request->input('status') === ArticleStatus::Published->value) {
            $rules['published_at'] = ['nullable', 'date'];
        } else {
            unset($input['published_at']);
        }

        $validated = Validator::make($input, $rules, [
            'slug.unique' => 'Slug artikel sudah digunakan.',
        ])->validate();

        if ($article !== null && $request->exists('organizational_unit_id')
            && (string) $request->input('organizational_unit_id') !== (string) $article->organizational_unit_id) {
            throw ValidationException::withMessages([
                'organizational_unit_id' => 'Unit artikel tidak dapat diubah melalui formulir ini.',
            ]);
        }

        if ($article === null && ! $request->user()->hasRole('super-admin')
            && $request->exists('organizational_unit_id')
            && (string) $request->input('organizational_unit_id') !== (string) $request->user()->organizational_unit_id) {
            throw ValidationException::withMessages([
                'organizational_unit_id' => 'Admin PC tidak dapat menetapkan artikel ke unit lain.',
            ]);
        }

        $validated['content'] = app(NewsContentSanitizer::class)->sanitize($validated['content']);
        $plainContent = html_entity_decode(strip_tags($validated['content']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('/[^\\s\\x{00A0}]/u', $plainContent) !== 1) {
            throw ValidationException::withMessages(['content' => 'Isi artikel wajib diisi dengan teks.']);
        }

        return $validated;
    }

    /** @param array<string, mixed> $validated */
    private function validateRelations(array $validated, OrganizationalUnit $unit, ?Article $article): array
    {
        foreach ([
            'article_category_id' => ArticleCategory::class,
            'article_type_id' => ArticleType::class,
        ] as $field => $model) {
            $id = $validated[$field] ?? null;
            if ($id === null) {
                continue;
            }

            $taxonomy = $model::query()->forUnit($unit)->find($id);
            if ($taxonomy === null) {
                throw ValidationException::withMessages([$field => 'Pilihan harus umum atau berasal dari unit artikel yang sama.']);
            }

            $existingId = $article?->{$field};
            $isNewAssignment = $article === null || (int) $existingId !== (int) $id;
            if ($isNewAssignment && ! $taxonomy->is_active) {
                throw ValidationException::withMessages([$field => 'Data nonaktif tidak tersedia untuk penugasan baru.']);
            }
        }

        return $validated;
    }

    private function unitForCreation(User $user, mixed $requestedUnitId = null): OrganizationalUnit
    {
        if ($user->canViewAllOrganizationalUnits()) {
            $unit = OrganizationalUnit::query()->where('is_active', true)->find($requestedUnitId);
            if ($unit === null) {
                throw ValidationException::withMessages(['organizational_unit_id' => 'Pilih unit organisasi aktif untuk artikel.']);
            }

            return $unit;
        }

        $unit = $user->organizationalUnit;
        abort_unless($user->canViewOwnPcUnit() && $unit instanceof OrganizationalUnit, 403);

        return $unit;
    }

    private function authorizeStatusChange(Article $article, ArticleStatus $status, bool $publicationDateChanged): void
    {
        $oldStatus = $article->status instanceof ArticleStatus
            ? $article->status
            : ArticleStatus::from((string) $article->status);

        if ($status === ArticleStatus::Published
            && ($oldStatus !== ArticleStatus::Published || $article->published_at === null || $publicationDateChanged)) {
            Gate::authorize('publish', $article);
        }

        if ($status === ArticleStatus::Archived && $oldStatus !== ArticleStatus::Archived) {
            Gate::authorize('archive', $article);
        }

        if ($publicationDateChanged && $status !== ArticleStatus::Published) {
            Gate::authorize('publish', $article);
        }
    }

    private function publicationDateForCreate(ArticleStatus $status, ?string $value, Article $article): ?Carbon
    {
        if ($status === ArticleStatus::Published) {
            Gate::authorize('publish', $article);

            return $this->publicationDate($value) ?? now();
        }

        if ($status === ArticleStatus::Archived) {
            Gate::authorize('archive', $article);
        }

        return null;
    }

    private function publicationDate(?string $value): ?Carbon
    {
        return $value === null || $value === ''
            ? null
            : Carbon::parse($value, config('app.timezone'))->utc();
    }

    private function dateValue(mixed $date): ?string
    {
        return $date instanceof Carbon ? $date->copy()->utc()->startOfMinute()->format('Y-m-d H:i:s') : null;
    }

    private function createdMessage(ArticleStatus $status): string
    {
        return match ($status) {
            ArticleStatus::Draft => 'Artikel berhasil disimpan sebagai draf.',
            ArticleStatus::Published => 'Artikel berhasil diterbitkan.',
            ArticleStatus::Archived => 'Artikel berhasil diarsipkan.',
        };
    }

    private function findVisibleArticle(User $user, int $id): Article
    {
        return Article::query()->visibleTo($user)->findOrFail($id);
    }

    private function visibleTaxonomies(string $model, Builder $unitIds): Builder
    {
        return $model::query()->where(fn (Builder $query) => $query->whereNull('organizational_unit_id')
            ->orWhereIn('organizational_unit_id', $unitIds));
    }

    private function availableCategories(OrganizationalUnit $unit, Article $article)
    {
        return ArticleCategory::query()->forUnit($unit)
            ->where(fn (Builder $query) => $query->where('is_active', true)
                ->orWhereKey($article->article_category_id))
            ->orderBy('name')->get(['id', 'name', 'is_active']);
    }

    private function availableTypes(OrganizationalUnit $unit, Article $article)
    {
        return ArticleType::query()->forUnit($unit)
            ->where(fn (Builder $query) => $query->where('is_active', true)
                ->orWhereKey($article->article_type_id))
            ->orderBy('name')->get(['id', 'name', 'is_active']);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::substr(Str::slug($title) ?: 'artikel', 0, 240);
        $slug = $base;
        $suffix = 2;

        while (Article::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function storeImage(?UploadedFile $image): ?string
    {
        return $image?->storePublicly('articles', 'public');
    }

    private function deleteManagedImage(?string $path): void
    {
        if ($path === null || preg_match('#\\Aarticles/[A-Za-z0-9_-]+\\.(?:jpg|jpeg|png|webp)\\z#i', $path) !== 1) {
            return;
        }

        try {
            if (Article::withTrashed()->where('featured_image_path', $path)->exists()) {
                return;
            }
        } catch (Throwable) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /** @return array{name: string, initials: string, role: string, unit: string} */
    private function identity(User $user): array
    {
        $user->loadMissing(['roles.permissions', 'organizationalUnit']);
        $parts = collect(preg_split('/\\s+/', trim($user->name)) ?: [])->filter();

        return [
            'name' => $user->name,
            'initials' => mb_strtoupper($parts->take(2)->map(fn (string $part) => mb_substr($part, 0, 1))->implode('')),
            'role' => $user->hasRole('super-admin') ? 'Super Admin' : 'Admin PC',
            'unit' => $user->canViewAllOrganizationalUnits()
                ? 'Cakupan global'
                : ($user->organizationalUnit?->name ?? 'Unit organisasi belum ditentukan'),
        ];
    }
}
