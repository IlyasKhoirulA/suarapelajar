<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Event::class);

        $statusCounts = Event::query()
            ->visibleTo($request->user())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(array_column(EventStatus::cases(), 'value'))],
        ]);

        $events = Event::query()
            ->visibleTo($request->user())
            ->with([
                'user:id,name',
                'organizationalUnit:id,name',
            ])
            ->when(
                $validated['search'] ?? null,
                fn (Builder $query, string $search) => $query->where('title', 'like', '%'.$search.'%')
            )
            ->when(
                $validated['status'] ?? null,
                fn (Builder $query, string $status) => $query->where('status', $status)
            )
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.events.index', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Agenda',
            'events' => $events,
            'filters' => $validated,
            'statistics' => [
                'draft' => (int) ($statusCounts[EventStatus::Draft->value] ?? 0),
                'published' => (int) ($statusCounts[EventStatus::Published->value] ?? 0),
                'archived' => (int) ($statusCounts[EventStatus::Archived->value] ?? 0),
            ],
        ]);
    }

    public function create(Request $request, NewsContentSanitizer $sanitizer): View
    {
        Gate::authorize('create', Event::class);

        $unit = $this->unitForCreation($request->user());

        $event = new Event([
            'organizational_unit_id' => $unit->getKey(),
            'status' => EventStatus::Draft,
        ]);

        return view('admin.events.form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Tambah Agenda',
            'event' => $event,
            'formAction' => route('admin.events.store'),
            'method' => 'POST',
            'editorContent' => $sanitizer->sanitize((string) old('content', '')),
            'canPublish' => Gate::allows('publish', $event),
            'canArchive' => Gate::allows('archive', $event),
            'startAtValue' => old('start_at', ''),
            'endAtValue' => old('end_at', ''),
            'publishedAtValue' => old(
                'published_at',
                now(config('app.timezone'))->format('Y-m-d\TH:i')
            ),
        ]);
    }

    public function store(Request $request, NewsContentSanitizer $sanitizer): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $unit = $this->unitForCreation($request->user());
        $validated = $this->validateEvent($request, $sanitizer);

        $event = new Event;
        $event->organizational_unit_id = $unit->getKey();
        $event->user_id = $request->user()->getKey();
        $event->title = $validated['title'];
        $event->slug = $this->uniqueSlug($validated['title']);
        $event->excerpt = $validated['excerpt'] ?? null;
        $event->content = $validated['content'];
        $event->location = $validated['location'] ?? null;
        $event->organizer = $validated['organizer'] ?? null;
        $event->start_at = $this->dateValue($validated['start_at']);
        $event->end_at = ! empty($validated['end_at'])
            ? $this->dateValue($validated['end_at'])
            : null;

        $event->status = EventStatus::from($validated['status']);
        $this->authorizeStatusAction($event->status, $event);

        $event->published_at = $event->status === EventStatus::Published
            ? $this->publicationDate($validated['published_at'] ?? null)
            : null;

        $newImagePath = $this->storeImage($request->file('featured_image'));
        $event->featured_image_path = $newImagePath;

        try {
            $event->save();
        } catch (Throwable $exception) {
            $this->deleteManagedImage($newImagePath);
            throw $exception;
        }

        $message = match ($event->status) {
            EventStatus::Draft => 'Agenda berhasil disimpan sebagai draf.',
            EventStatus::Published => 'Agenda berhasil diterbitkan.',
            EventStatus::Archived => 'Agenda berhasil diarsipkan.',
        };

        return redirect()
            ->route('admin.events.index')
            ->with('status', $message);
    }

    public function show(
        Request $request,
        Event $event,
        NewsContentSanitizer $sanitizer
    ): View {
        Gate::authorize('view', $event);

        $event->load([
            'user:id,name',
            'organizationalUnit:id,name',
        ]);

        return view('admin.events.show', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Detail Agenda',
            'event' => $event,
            'contentHtml' => $sanitizer->sanitize((string) $event->content),
        ]);
    }

    public function edit(
        Request $request,
        Event $event,
        NewsContentSanitizer $sanitizer
    ): View {
        Gate::authorize('update', $event);

        $event->load([
            'user:id,name',
            'organizationalUnit:id,name',
        ]);

        $currentStatus = $event->status instanceof EventStatus
            ? $event->status->value
            : $event->status;

        return view('admin.events.form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Edit Agenda',
            'event' => $event,
            'formAction' => route('admin.events.update', $event),
            'method' => 'PUT',
            'editorContent' => $sanitizer->sanitize(
                (string) old('content', $event->content)
            ),
            'canPublish' => Gate::allows('publish', $event),
            'canArchive' => Gate::allows('archive', $event),
            'startAtValue' => old(
                'start_at',
                $event->start_at?->copy()
                    ->timezone(config('app.timezone'))
                    ->format('Y-m-d\TH:i') ?? ''
            ),
            'endAtValue' => old(
                'end_at',
                $event->end_at?->copy()
                    ->timezone(config('app.timezone'))
                    ->format('Y-m-d\TH:i') ?? ''
            ),
            'publishedAtValue' => old(
                'published_at',
                $event->published_at?->copy()
                    ->timezone(config('app.timezone'))
                    ->format('Y-m-d\TH:i')
                    ?? now(config('app.timezone'))->format('Y-m-d\TH:i')
            ),
        ]);
    }

    public function update(
        Request $request,
        Event $event,
        NewsContentSanitizer $sanitizer
    ): RedirectResponse {
        Gate::authorize('update', $event);

        $validated = $this->validateEvent($request, $sanitizer);

        $event->title = $validated['title'];
        $event->excerpt = $validated['excerpt'] ?? null;
        $event->content = $validated['content'];
        $event->location = $validated['location'] ?? null;
        $event->organizer = $validated['organizer'] ?? null;
        $event->start_at = $this->dateValue($validated['start_at']);
        $event->end_at = ! empty($validated['end_at'])
            ? $this->dateValue($validated['end_at'])
            : null;

        $originalStatus = $event->status;
        $newStatus = EventStatus::from($validated['status']);

        $publicationDateSubmitted = $request->exists('published_at');

        if (
            $newStatus !== $originalStatus
            || (
                $newStatus === EventStatus::Published
                && ($event->published_at === null || $publicationDateSubmitted)
            )
        ) {
            $this->authorizeStatusAction($newStatus, $event);
        }

        $event->status = $newStatus;

        if ($event->status === EventStatus::Published) {
            if ($publicationDateSubmitted) {
                $event->published_at = $this->publicationDate(
                    $validated['published_at'] ?? null
                );
            } elseif ($event->published_at === null) {
                $event->published_at = now();
            }
        }

        if ($event->status === EventStatus::Draft) {
            $event->published_at = null;
        }

        $newImagePath = $this->storeImage(
            $request->file('featured_image')
        );

        if ($newImagePath !== null) {
            $event->featured_image_path = $newImagePath;
        }

        try {
            $event->save();
        } catch (Throwable $exception) {
            $this->deleteManagedImage($newImagePath);
            throw $exception;
        }

        $message = $event->status !== $originalStatus
            ? match ($event->status) {
                EventStatus::Published => 'Agenda berhasil diterbitkan.',
                EventStatus::Archived => 'Agenda berhasil diarsipkan.',
                EventStatus::Draft => 'Agenda berhasil diperbarui.',
            }
            : 'Agenda berhasil diperbarui.';

        return redirect()
            ->route('admin.events.index')
            ->with('status', $message);
    }

    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $event->delete();

        return redirect()
            ->route('admin.events.index')
            ->with('status', 'Agenda berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEvent(
        Request $request,
        NewsContentSanitizer $sanitizer
    ): array {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:16000'],
            'content' => ['required', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'start_at' => ['required', 'date'],
            'end_at' => [
                'nullable',
                'date',
                'after_or_equal:start_at',
            ],
            'published_at' => ['nullable', 'date'],
            'featured_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'status' => [
                'required',
                Rule::in(array_column(EventStatus::cases(), 'value')),
            ],
        ]);

        $validated['content'] = $sanitizer->sanitize(
            $validated['content']
        );

        $plainContent = html_entity_decode(
            strip_tags($validated['content']),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        if (preg_match('/[^\s\x{00A0}]/u', $plainContent) !== 1) {
            throw ValidationException::withMessages([
                'content' => 'Isi agenda wajib diisi dengan teks.',
            ]);
        }

        return $validated;
    }

    private function dateValue(string $value): Carbon
    {
        return Carbon::parse($value, config('app.timezone'))->utc();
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
        $baseSlug = Str::substr(
            Str::slug($title) ?: 'agenda',
            0,
            240
        );

        $slug = $baseSlug;
        $suffix = 2;

        while (Event::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }

    private function storeImage(?UploadedFile $image): ?string
    {
        return $image?->storePublicly('events', 'public');
    }

    private function authorizeStatusAction(
        EventStatus $status,
        Event $event
    ): void {
        if ($status === EventStatus::Published) {
            Gate::authorize('publish', $event);
        } elseif ($status === EventStatus::Archived) {
            Gate::authorize('archive', $event);
        }
    }

    private function deleteManagedImage(?string $path): void
    {
        if (
            $path !== null
            && preg_match(
                '#\Aevents/[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp)\z#i',
                $path
            ) === 1
        ) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return array{name: string, initials: string, role: string, unit: string}
     */
    private function identity(User $user): array
    {
        $user->loadMissing([
            'roles.permissions',
            'organizationalUnit',
        ]);

        $nameParts = collect(
            preg_split('/\s+/', trim($user->name)) ?: []
        )->filter();

        $initials = $nameParts
            ->take(2)
            ->map(fn (string $part) => mb_substr($part, 0, 1))
            ->implode('');

        return [
            'name' => $user->name,
            'initials' => mb_strtoupper($initials),
            'role' => $user->hasRole('super-admin')
                ? 'Super Admin'
                : ($user->hasRole('admin-pc')
                    ? 'Admin PC'
                    : 'Administrator'),
            'unit' => $user->canViewAllOrganizationalUnits()
                ? 'Cakupan global'
                : ($user->organizationalUnit?->name
                    ?? 'Unit organisasi belum ditentukan'),
        ];
    }
}
