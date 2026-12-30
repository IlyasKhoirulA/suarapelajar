<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GalleryAlbumStatus;
use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Models\OrganizationalUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class GalleryAlbumController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', GalleryAlbum::class);

        $statusCounts = GalleryAlbum::query()
            ->visibleTo($request->user())
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => [
                'nullable',
                Rule::in(array_column(GalleryAlbumStatus::cases(), 'value')),
            ],
        ]);

        $albums = GalleryAlbum::query()
            ->visibleTo($request->user())
            ->with([
                'user:id,name',
                'organizationalUnit:id,name',
            ])
            ->withCount('photos')
            ->with(['photos' => fn ($query) => $query->limit(1)])
            ->when(
                $validated['search'] ?? null,
                fn (Builder $query, string $search) =>
                    $query->where('title', 'like', '%'.$search.'%')
            )
            ->when(
                $validated['status'] ?? null,
                fn (Builder $query, string $status) =>
                    $query->where('status', $status)
            )
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.gallery.index', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Galeri',
            'albums' => $albums,
            'filters' => $validated,
            'statistics' => [
                'draft' => (int) ($statusCounts[GalleryAlbumStatus::Draft->value] ?? 0),
                'published' => (int) ($statusCounts[GalleryAlbumStatus::Published->value] ?? 0),
                'archived' => (int) ($statusCounts[GalleryAlbumStatus::Archived->value] ?? 0),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', GalleryAlbum::class);

        $unit = $this->unitForCreation($request->user());

        $album = new GalleryAlbum([
            'organizational_unit_id' => $unit->getKey(),
            'status' => GalleryAlbumStatus::Draft,
        ]);

        return view('admin.gallery.form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Tambah Album Galeri',
            'album' => $album,
            'formAction' => route('admin.gallery.store'),
            'method' => 'POST',
            'canPublish' => Gate::allows('publish', $album),
            'canArchive' => Gate::allows('archive', $album),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', GalleryAlbum::class);

        $unit = $this->unitForCreation($request->user());
        $validated = $this->validateAlbum($request);

        $album = new GalleryAlbum();
        $album->organizational_unit_id = $unit->getKey();
        $album->user_id = $request->user()->getKey();
        $album->title = $validated['title'];
        $album->slug = $this->uniqueSlug($validated['title']);
        $album->description = $validated['description'] ?? null;

        $album->status = GalleryAlbumStatus::from($validated['status']);
        $this->authorizeStatusAction($album->status, $album);

        $album->published_at = $album->status === GalleryAlbumStatus::Published
            ? now()
            : null;

        $uploadedPaths = [];

        try {
            DB::transaction(function () use (
                $album,
                $request,
                &$uploadedPaths
            ): void {
                $album->save();

                $uploadedPaths = $this->storePhotos(
                    $request->file('photos', [])
                );

                $this->createPhotoRecords(
                    $album,
                    $uploadedPaths,
                    $request->input('captions', [])
                );
            });
        } catch (Throwable $exception) {
            $this->deleteManagedPhotos($uploadedPaths);
            throw $exception;
        }

        return redirect()
            ->route('admin.gallery.index')
            ->with('status', 'Album galeri berhasil dibuat.');
    }

    public function show(
        Request $request,
        GalleryAlbum $album
    ): View {
        Gate::authorize('view', $album);

        $album->load([
            'user:id,name',
            'organizationalUnit:id,name',
            'photos',
        ]);

        return view('admin.gallery.show', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Detail Album',
            'album' => $album,
        ]);
    }

    public function edit(
        Request $request,
        GalleryAlbum $album
    ): View {
        Gate::authorize('update', $album);

        $album->load('photos');

        return view('admin.gallery.form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Edit Album Galeri',
            'album' => $album,
            'formAction' => route('admin.gallery.update', $album),
            'method' => 'PUT',
            'canPublish' => Gate::allows('publish', $album),
            'canArchive' => Gate::allows('archive', $album),
        ]);
    }

    
    public function update(
        Request $request,
        GalleryAlbum $album
    ): RedirectResponse {
        Gate::authorize('update', $album);

        $validated = $this->validateAlbum($request, $album);

        $album->title = $validated['title'];
        $album->description = $validated['description'] ?? null;

        $originalStatus = $album->status;
        $newStatus = GalleryAlbumStatus::from($validated['status']);

        if ($newStatus !== $originalStatus) {
            $this->authorizeStatusAction($newStatus, $album);
        }

        $album->status = $newStatus;

        if ($newStatus === GalleryAlbumStatus::Published) {
            $album->published_at ??= now();
        } else {
            $album->published_at = null;
        }

        $existingPhotos = $validated['existing_photos'] ?? [];
        $uploadedPaths = [];

        try {
            DB::transaction(function () use (
                $album,
                $request,
                $existingPhotos,
                &$uploadedPaths
            ): void {
                // Simpan informasi album.
                $album->save();

                // Perbarui caption dan urutan foto lama.
                foreach ($existingPhotos as $photoId => $photoData) {
                    $photo = $album->photos()
                        ->whereKey($photoId)
                        ->first();

                    abort_unless($photo, 404);

                    $photo->caption = $photoData['caption'] ?? null;
                    $photo->sort_order = (int) $photoData['sort_order'];
                    $photo->save();
                }

                // Tambahkan foto baru tanpa menghapus foto lama.
                $uploadedPaths = $this->storePhotos(
                    $request->file('photos', [])
                );

                $this->createPhotoRecords(
                    $album,
                    $uploadedPaths,
                    $request->input('captions', [])
                );
            });
        } catch (Throwable $exception) {
            $this->deleteManagedPhotos($uploadedPaths);
            throw $exception;
        }

        return redirect()
            ->route('admin.gallery.edit', $album)
            ->with('status', 'Album dan pengaturan foto berhasil diperbarui.');
    }


    public function destroy(GalleryAlbum $album): RedirectResponse
    {
        Gate::authorize('delete', $album);

        $album->delete();

        return redirect()
            ->route('admin.gallery.index')
            ->with('status', 'Album galeri berhasil dihapus.');
    }

    public function destroyPhoto(
        GalleryAlbum $album,
        GalleryPhoto $photo
    ): RedirectResponse {
        Gate::authorize('update', $album);

        abort_unless(
            $photo->gallery_album_id === $album->getKey(),
            404
        );

        $path = $photo->image_path;

        $photo->delete();

        $this->deleteManagedPhotos([$path]);

        return redirect()
            ->route('admin.gallery.edit', $album)
            ->with('status', 'Foto berhasil dihapus.');
    }

    
    private function validateAlbum(
        Request $request,
        ?GalleryAlbum $album = null
    ): array {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => [
                'required',
                Rule::in(array_column(GalleryAlbumStatus::cases(), 'value')),
            ],
            'photos' => ['nullable', 'array', 'max:20'],
            'photos.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:255'],
        ];

        // Aturan tambahan hanya untuk proses edit album.
        if ($album !== null) {
            $rules['existing_photos'] = ['nullable', 'array'];
            $rules['existing_photos.*'] = ['required', 'array'];
            $rules['existing_photos.*.caption'] = [
                'nullable',
                'string',
                'max:255',
            ];
            $rules['existing_photos.*.sort_order'] = [
                'required',
                'integer',
                'min:0',
                'max:9999',
            ];
        }

        $validated = $request->validate($rules);

        // Pastikan setiap ID foto benar-benar milik album ini.
        if ($album !== null) {
            foreach (array_keys($validated['existing_photos'] ?? []) as $photoId) {
                abort_unless(
                    ctype_digit((string) $photoId)
                        && $album->photos()->whereKey($photoId)->exists(),
                    404
                );
            }
        }

        return $validated;
    }


    private function storePhotos(array $photos): array
    {
        $paths = [];

        foreach ($photos as $photo) {
            if ($photo instanceof UploadedFile) {
                $paths[] = $photo->storePublicly(
                    'gallery',
                    'public'
                );
            }
        }

        return $paths;
    }

    private function createPhotoRecords(
        GalleryAlbum $album,
        array $paths,
        array $captions = []
    ): void {
        $lastOrder = (int) $album->photos()->max('sort_order');

        foreach ($paths as $index => $path) {
            $album->photos()->create([
                'image_path' => $path,
                'caption' => $captions[$index] ?? null,
                'sort_order' => $lastOrder + $index + 1,
            ]);
        }
    }

    private function deleteManagedPhotos(array $paths): void
    {
        foreach ($paths as $path) {
            if (
                is_string($path)
                && preg_match(
                    '#\Agallery/[A-Za-z0-9/_-]+\.(?:jpg|jpeg|png|webp)\z#i',
                    $path
                ) === 1
            ) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private function uniqueSlug(string $title): string
    {
        $baseSlug = Str::substr(
            Str::slug($title) ?: 'galeri',
            0,
            240
        );

        $slug = $baseSlug;
        $suffix = 2;

        while (
            GalleryAlbum::withTrashed()
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }

    private function authorizeStatusAction(
        GalleryAlbumStatus $status,
        GalleryAlbum $album
    ): void {
        if ($status === GalleryAlbumStatus::Published) {
            Gate::authorize('publish', $album);
        } elseif ($status === GalleryAlbumStatus::Archived) {
            Gate::authorize('archive', $album);
        }
    }

    private function unitForCreation(User $user): OrganizationalUnit
    {
        $unit = $user->organizationalUnit;

        abort_unless(
            $unit instanceof OrganizationalUnit
                && $unit->is_active
                && $user->canAccessOrganizationalUnit($unit),
            403
        );

        return $unit;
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
