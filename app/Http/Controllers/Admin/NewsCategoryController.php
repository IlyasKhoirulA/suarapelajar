<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\OrganizationalUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewsCategoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $categories = $this->categoriesFor($request->user())
            ->with('organizationalUnit:id,name')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.news-categories.index', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Kategori Berita',
            'categories' => $categories,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Category::class);

        return $this->formView($request, new Category);
    }

    public function store(Request $request): RedirectResponse
    {
        $unitId = $this->validatedUnitId($request);
        $validated = $this->validatedAttributes($request);
        $category = new Category;
        $category->organizational_unit_id = $unitId;

        Gate::authorize('create', $category);

        $category->name = $validated['name'];
        $category->slug = $this->uniqueSlug($validated['name']);
        $category->description = $validated['description'] ?? null;
        $category->is_active = (bool) $validated['is_active'];
        $category->save();

        return redirect()->route('admin.news-categories.index')
            ->with('status', 'Kategori berita berhasil ditambahkan.');
    }

    public function edit(Request $request, int $category): View
    {
        $record = $this->findVisibleCategory($request->user(), $category);
        Gate::authorize('update', $record);
        $record->load('organizationalUnit:id,name');

        return $this->formView($request, $record);
    }

    public function update(Request $request, int $category): RedirectResponse
    {
        $record = $this->findVisibleCategory($request->user(), $category);
        Gate::authorize('update', $record);

        $unitId = $this->validatedUnitId($request, $record);
        $validated = $this->validatedAttributes($request);
        $record->name = $validated['name'];
        $record->slug = $record->isDirty('name')
            ? $this->uniqueSlug($validated['name'], $record)
            : $record->slug;
        $record->description = $validated['description'] ?? null;
        $record->is_active = (bool) $validated['is_active'];

        if ($record->organizational_unit_id !== $unitId && $unitId !== null
            && $record->news()->withTrashed()->where('organizational_unit_id', '!=', $unitId)->exists()) {
            throw ValidationException::withMessages([
                'organizational_unit_id' => 'Kategori tidak dapat dipindahkan karena digunakan berita dari unit lain.',
            ]);
        }

        $record->organizational_unit_id = $unitId;
        $record->save();

        return redirect()->route('admin.news-categories.index')
            ->with('status', 'Kategori berita berhasil diperbarui.');
    }

    public function toggleActive(Request $request, int $category): RedirectResponse
    {
        $record = $this->findVisibleCategory($request->user(), $category);
        Gate::authorize('toggleActive', $record);
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $record->is_active = (bool) $validated['is_active'];
        $record->save();

        return redirect()->route('admin.news-categories.index')
            ->with('status', $record->is_active
                ? 'Kategori berita berhasil diaktifkan.'
                : 'Kategori berita berhasil dinonaktifkan.');
    }

    private function categoriesFor(User $user): Builder
    {
        if ($user->hasRole('super-admin')) {
            return Category::query();
        }

        abort_unless($user->canViewOwnPcUnit(), 403);

        return Category::query()->where('organizational_unit_id', $user->organizational_unit_id);
    }

    private function findVisibleCategory(User $user, int $category): Category
    {
        return $this->categoriesFor($user)->findOrFail($category);
    }

    private function validatedUnitId(Request $request, ?Category $record = null): ?int
    {
        $user = $request->user();

        if ($user->hasRole('super-admin')) {
            $validated = $request->validate([
                'organizational_unit_id' => [
                    'sometimes',
                    'nullable',
                    'integer',
                    Rule::exists('organizational_units', 'id')->where('is_active', true),
                ],
            ]);

            return array_key_exists('organizational_unit_id', $validated)
                ? (isset($validated['organizational_unit_id']) ? (int) $validated['organizational_unit_id'] : null)
                : $record?->organizational_unit_id;
        }

        abort_unless($user->canViewOwnPcUnit(), 403);
        $ownUnitId = (int) $user->organizational_unit_id;

        if ($request->exists('organizational_unit_id')
            && (string) $request->input('organizational_unit_id') !== (string) $ownUnitId) {
            throw ValidationException::withMessages([
                'organizational_unit_id' => 'Admin PC tidak dapat mengubah cakupan unit kategori.',
            ]);
        }

        return $ownUnitId;
    }

    private function validatedAttributes(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['required', 'boolean'],
        ]);

        if (Str::slug($validated['name']) === '') {
            throw ValidationException::withMessages([
                'name' => 'Nama kategori harus menghasilkan slug yang valid.',
            ]);
        }

        return $validated;
    }

    private function uniqueSlug(string $name, ?Category $record = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (Category::query()
            ->where('slug', $slug)
            ->when($record, fn (Builder $query) => $query->whereKeyNot($record->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function formView(Request $request, Category $category): View
    {
        $canChooseUnit = $request->user()->hasRole('super-admin');

        return view('admin.news-categories.form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => $category->exists ? 'Edit Kategori Berita' : 'Tambah Kategori Berita',
            'category' => $category,
            'canChooseUnit' => $canChooseUnit,
            'units' => $canChooseUnit
                ? OrganizationalUnit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'type'])
                : collect(),
        ]);
    }

    /** @return array{name: string, initials: string, role: string, unit: string} */
    private function identity(User $user): array
    {
        $user->loadMissing(['roles.permissions', 'organizationalUnit']);
        $parts = collect(preg_split('/\s+/', trim($user->name)) ?: [])->filter();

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
