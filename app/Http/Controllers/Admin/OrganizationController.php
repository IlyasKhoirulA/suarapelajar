<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrganizationMember;
use App\Models\OrganizationPeriod;
use App\Models\OrganizationalUnit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', OrganizationalUnit::class);

        $units = OrganizationalUnit::query()
            ->visibleTo($request->user())
            ->withCount('organizationPeriods')
            ->with([
                'activeOrganizationPeriod' => fn ($query) => $query
                    ->withCount('members'),
            ])
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.organization.index', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Struktur Kepengurusan',
            'units' => $units,
        ]);
    }

    public function periods(
        Request $request,
        OrganizationalUnit $unit
    ): View {
        $this->authorizeUnit($request->user(), $unit);

        $periods = $unit->organizationPeriods()
            ->withCount('members')
            ->orderByDesc('start_date')
            ->paginate(10);

        return view('admin.organization.periods', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Periode Kepengurusan',
            'unit' => $unit,
            'periods' => $periods,
        ]);
    }

    public function createPeriod(
        Request $request,
        OrganizationalUnit $unit
    ): View {
        $this->authorizeUnit($request->user(), $unit);
        abort_unless($request->user()->hasPermissionTo('content.create'), 403);

        return view('admin.organization.period-form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Tambah Periode Kepengurusan',
            'unit' => $unit,
            'period' => new OrganizationPeriod(),
            'formAction' => route('admin.organization.periods.store', $unit),
            'method' => 'POST',
        ]);
    }

    public function storePeriod(
        Request $request,
        OrganizationalUnit $unit
    ): RedirectResponse {
        $this->authorizeUnit($request->user(), $unit);
        abort_unless($request->user()->hasPermissionTo('content.create'), 403);

        $validated = $this->validatePeriod($request, $unit);

        $unit->organizationPeriods()->create([
            'name' => $validated['name'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'is_active' => false,
        ]);

        return redirect()
            ->route('admin.organization.periods.index', $unit)
            ->with('status', 'Periode kepengurusan berhasil ditambahkan.');
    }

    public function editPeriod(
        Request $request,
        OrganizationalUnit $unit,
        OrganizationPeriod $period
    ): View {
        $this->authorizePeriod($request->user(), $unit, $period);
        abort_unless($request->user()->hasPermissionTo('content.update'), 403);

        return view('admin.organization.period-form', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Edit Periode Kepengurusan',
            'unit' => $unit,
            'period' => $period,
            'formAction' => route(
                'admin.organization.periods.update',
                [$unit, $period]
            ),
            'method' => 'PUT',
        ]);
    }

    public function updatePeriod(
        Request $request,
        OrganizationalUnit $unit,
        OrganizationPeriod $period
    ): RedirectResponse {
        $this->authorizePeriod($request->user(), $unit, $period);
        abort_unless($request->user()->hasPermissionTo('content.update'), 403);

        $validated = $this->validatePeriod($request, $unit, $period);

        $period->update([
            'name' => $validated['name'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
        ]);

        return redirect()
            ->route('admin.organization.periods.index', $unit)
            ->with('status', 'Periode kepengurusan berhasil diperbarui.');
    }

    public function activatePeriod(
        Request $request,
        OrganizationalUnit $unit,
        OrganizationPeriod $period
    ): RedirectResponse {
        $this->authorizePeriod($request->user(), $unit, $period);
        abort_unless($request->user()->hasPermissionTo('content.update'), 403);

        DB::transaction(function () use ($unit, $period): void {
            $lockedUnit = OrganizationalUnit::query()
                ->lockForUpdate()
                ->findOrFail($unit->getKey());

            $lockedPeriod = OrganizationPeriod::query()
                ->where('organizational_unit_id', $lockedUnit->getKey())
                ->lockForUpdate()
                ->findOrFail($period->getKey());

            $lockedUnit->organizationPeriods()
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $lockedPeriod->update(['is_active' => true]);
        });

        return redirect()
            ->route('admin.organization.periods.index', $unit)
            ->with('status', 'Periode berhasil diaktifkan. Periode sebelumnya otomatis diarsipkan.');
    }

    public function members(
        Request $request,
        OrganizationalUnit $unit,
        OrganizationPeriod $period
    ): View {
        $this->authorizePeriod($request->user(), $unit, $period);

        $members = $period->members()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.organization.members', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => 'Anggota Kepengurusan',
            'unit' => $unit,
            'period' => $period,
            'members' => $members,
        ]);
    }

    public function storeMember(
        Request $request,
        OrganizationalUnit $unit,
        OrganizationPeriod $period
    ): RedirectResponse {
        $this->authorizePeriod($request->user(), $unit, $period);
        abort_unless($request->user()->hasPermissionTo('content.create'), 403);

        $period->members()->create($this->validateMember($request));

        return redirect()
            ->route('admin.organization.members.index', [$unit, $period])
            ->with('status', 'Anggota kepengurusan berhasil ditambahkan.');
    }

    public function updateMember(
        Request $request,
        OrganizationalUnit $unit,
        OrganizationPeriod $period,
        OrganizationMember $member
    ): RedirectResponse {
        $this->authorizePeriod($request->user(), $unit, $period);
        abort_unless($request->user()->hasPermissionTo('content.update'), 403);

        abort_unless(
            (int) $member->organization_period_id === (int) $period->getKey(),
            404
        );

        $member->update($this->validateMember($request));

        return redirect()
            ->route('admin.organization.members.index', [$unit, $period])
            ->with('status', 'Data anggota berhasil diperbarui.');
    }

    public function destroyMember(
        Request $request,
        OrganizationalUnit $unit,
        OrganizationPeriod $period,
        OrganizationMember $member
    ): RedirectResponse {
        $this->authorizePeriod($request->user(), $unit, $period);
        abort_unless($request->user()->hasPermissionTo('content.delete'), 403);

        abort_unless(
            (int) $member->organization_period_id === (int) $period->getKey(),
            404
        );

        $member->delete();

        return redirect()
            ->route('admin.organization.members.index', [$unit, $period])
            ->with('status', 'Anggota kepengurusan berhasil dihapus.');
    }

    private function validatePeriod(
        Request $request,
        OrganizationalUnit $unit,
        ?OrganizationPeriod $period = null
    ): array {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('organization_periods', 'name')
                    ->where('organizational_unit_id', $unit->getKey())
                    ->ignore($period?->getKey()),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
            ],
        ]);
    }

    private function validateMember(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]) + [
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function authorizeUnit(
        User $user,
        OrganizationalUnit $unit
    ): void {
        Gate::authorize('view', $unit);
    }

    private function authorizePeriod(
        User $user,
        OrganizationalUnit $unit,
        OrganizationPeriod $period
    ): void {
        $this->authorizeUnit($user, $unit);

        abort_unless(
            (int) $period->organizational_unit_id === (int) $unit->getKey(),
            404
        );
    }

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

        $role = match (true) {
            $user->hasRole('super-admin') => 'Super Admin',
            $user->hasRole('admin-pc') => 'Admin PC',
            $user->hasRole('admin-pac') => 'Admin PAC',
            $user->hasRole('admin-pk') => 'Admin PK',
            default => 'Administrator',
        };

        return [
            'name' => $user->name,
            'initials' => mb_strtoupper($initials),
            'role' => $role,
            'unit' => $user->canViewAllOrganizationalUnits()
                ? 'Cakupan global'
                : ($user->organizationalUnit?->name
                    ?? 'Unit organisasi belum ditentukan'),
        ];
    }
}
