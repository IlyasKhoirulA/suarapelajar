<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ArticleCategory;
use App\Models\ArticleType;
use App\Models\OrganizationalUnit;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ArticleTaxonomyController extends Controller
{
    public function index(Request $request): View
    {
        $definition = $this->definition($request);
        Gate::authorize('viewAny', $definition['model']);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $records = $this->recordsQuery($definition, $request->user())
            ->with('organizationalUnit:id,name')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.articles.taxonomy.index', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => $definition['title'],
            'definition' => $definition,
            'records' => $records,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $definition = $this->definition($request);
        Gate::authorize('create', $definition['model']);

        return $this->formView($request, $definition, new $definition['model']);
    }

    public function store(Request $request): RedirectResponse
    {
        $definition = $this->definition($request);
        Gate::authorize('create', $definition['model']);
        $validated = $this->validateRecord($request, $definition);
        $record = new $definition['model'];
        $this->fillRecord($record, $validated, $request->user(), $definition, true);
        $record->save();

        return redirect()->route($definition['routePrefix'].'.index')
            ->with('status', $definition['singular'].' berhasil ditambahkan.');
    }

    public function edit(Request $request, int $record): View
    {
        $definition = $this->definition($request);
        $item = $this->findVisibleRecord($definition, $request->user(), $record);
        Gate::authorize('update', $item);
        $item->load('organizationalUnit:id,name');

        return $this->formView($request, $definition, $item);
    }

    public function update(Request $request, int $record): RedirectResponse
    {
        $definition = $this->definition($request);
        $item = $this->findVisibleRecord($definition, $request->user(), $record);
        Gate::authorize('update', $item);
        $validated = $this->validateRecord($request, $definition, $item);
        $this->fillRecord($item, $validated, $request->user(), $definition, false);

        try {
            $item->save();
        } catch (DomainException $exception) {
            throw ValidationException::withMessages([
                'organizational_unit_id' => $exception->getMessage(),
            ]);
        }

        return redirect()->route($definition['routePrefix'].'.index')
            ->with('status', $definition['singular'].' berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, int $record): RedirectResponse
    {
        $definition = $this->definition($request);
        $item = $this->findVisibleRecord($definition, $request->user(), $record);
        Gate::authorize('update', $item);
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $item->is_active = (bool) $validated['is_active'];
        $item->save();

        return redirect()->route($definition['routePrefix'].'.index')
            ->with('status', $definition['singular'].($item->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    private function definition(Request $request): array
    {
        $isCategory = $request->routeIs('admin.article-categories.*');

        return $isCategory ? [
            'model' => ArticleCategory::class,
            'policy' => ArticleCategory::class,
            'table' => 'article_categories',
            'routePrefix' => 'admin.article-categories',
            'title' => 'Kategori Artikel',
            'singular' => 'Kategori artikel',
            'kind' => 'kategori',
        ] : [
            'model' => ArticleType::class,
            'policy' => ArticleType::class,
            'table' => 'article_types',
            'routePrefix' => 'admin.article-types',
            'title' => 'Jenis Artikel',
            'singular' => 'Jenis artikel',
            'kind' => 'jenis',
        ];
    }

    private function recordsQuery(array $definition, User $user): Builder
    {
        $query = $definition['model']::query();

        if ($user->canViewAllOrganizationalUnits()) {
            return $query;
        }

        abort_unless($user->canViewOwnPcUnit(), 403);

        return $query->where('organizational_unit_id', $user->organizational_unit_id);
    }

    private function findVisibleRecord(array $definition, User $user, int $record): ArticleCategory|ArticleType
    {
        return $this->recordsQuery($definition, $user)->findOrFail($record);
    }

    private function validateRecord(Request $request, array $definition, ArticleCategory|ArticleType|null $item = null): array
    {
        $slug = Str::slug((string) ($request->input('slug') ?: $request->input('name')));
        $input = $request->all();
        $input['slug'] = $slug;
        $unitRule = ['nullable', 'integer', Rule::exists('organizational_units', 'id')];
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique($definition['table'], 'slug')->ignore($item?->getKey())],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['required', 'boolean'],
        ];

        if ($request->user()->hasRole('super-admin')) {
            $rules['organizational_unit_id'] = $unitRule;
        }

        $validated = Validator::make($input, $rules, [
            'slug.unique' => 'Slug sudah digunakan secara global.',
        ])->validate();

        $this->assertUnitInputAllowed($request, $item);

        return $validated;
    }

    private function assertUnitInputAllowed(Request $request, ArticleCategory|ArticleType|null $item): void
    {
        $user = $request->user();
        if ($user->hasRole('super-admin')) {
            return;
        }

        $ownUnitId = (int) $user->organizational_unit_id;
        if ($request->exists('organizational_unit_id')
            && (string) $request->input('organizational_unit_id') !== (string) $ownUnitId) {
            throw ValidationException::withMessages([
                'organizational_unit_id' => 'Admin PC tidak dapat mengubah cakupan unit data.',
            ]);
        }

        if ($item !== null && (int) $item->organizational_unit_id !== $ownUnitId) {
            abort(404);
        }
    }

    private function fillRecord(ArticleCategory|ArticleType $item, array $validated, User $user, array $definition, bool $creating): void
    {
        $item->name = $validated['name'];
        $item->slug = $validated['slug'];
        $item->description = $validated['description'] ?? null;
        $item->is_active = (bool) $validated['is_active'];

        if ($user->hasRole('super-admin')) {
            if ($creating || array_key_exists('organizational_unit_id', $validated)) {
                $item->organizational_unit_id = $validated['organizational_unit_id'] ?? null;
            }

            return;
        }

        $unit = $user->organizationalUnit;
        abort_unless($unit !== null && $unit->type === 'pc' && $unit->is_active, 403);
        $item->organizational_unit_id = $unit->getKey();
    }

    private function formView(Request $request, array $definition, ArticleCategory|ArticleType $item): View
    {
        $canChooseUnit = $request->user()->canViewAllOrganizationalUnits();

        return view('admin.articles.taxonomy.form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => $item->exists ? 'Edit '.$definition['singular'] : 'Tambah '.$definition['singular'],
            'definition' => $definition,
            'record' => $item,
            'canChooseUnit' => $canChooseUnit,
            'units' => $canChooseUnit
                ? OrganizationalUnit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'type'])
                : collect(),
            'formAction' => $item->exists
                ? route($definition['routePrefix'].'.update', $item)
                : route($definition['routePrefix'].'.store'),
            'method' => $item->exists ? 'PUT' : 'POST',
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
