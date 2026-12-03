<?php

namespace Tests\Unit;

use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Policies\OrganizationalUnitPolicy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class OrganizationalUnitAuthorizationTest extends TestCase
{
    public function test_super_admin_with_global_permission_can_access_any_unit(): void
    {
        $superAdmin = $this->userWithRole('super-admin', ['units.view-global'], 1);
        $policy = new OrganizationalUnitPolicy;
        $pacUnit = $this->unit(20, 'pac');

        $this->assertTrue($superAdmin->canAccessOrganizationalUnit($pacUnit));
        $this->assertTrue($policy->viewAny($superAdmin));
        $this->assertTrue($policy->view($superAdmin, $pacUnit));
        $this->assertSame([], OrganizationalUnit::query()->visibleTo($superAdmin)->getQuery()->wheres ?? []);
    }

    public function test_gate_and_policy_allow_super_admin_global_access(): void
    {
        $superAdmin = $this->userWithRole('super-admin', ['units.view-global'], 1);
        $unit = $this->unit(20, 'pk');
        $gate = Gate::forUser($superAdmin);

        $this->assertTrue($gate->allows('units.view-global'));
        $this->assertTrue($gate->allows('viewAny', OrganizationalUnit::class));
        $this->assertTrue($gate->allows('view', $unit));
    }

    public function test_admin_pc_is_limited_to_its_assigned_pc_unit(): void
    {
        $adminPc = $this->userWithRole('admin-pc', ['units.view-own'], 7);
        $adminPc->setRelation('organizationalUnit', $this->unit(7, 'pc'));
        $policy = new OrganizationalUnitPolicy;

        $this->assertTrue($adminPc->canAccessOrganizationalUnit($this->unit(7, 'pc')));
        $this->assertFalse($adminPc->canAccessOrganizationalUnit($this->unit(8, 'pc')));
        $this->assertFalse($adminPc->canAccessOrganizationalUnit($this->unit(7, 'pac')));
        $this->assertTrue($policy->viewAny($adminPc));

        $query = OrganizationalUnit::query()->visibleTo($adminPc);
        $this->assertSame([7, 'pc', true], $query->getBindings());
    }

    public function test_global_permission_cannot_expand_admin_pc_access(): void
    {
        $adminPc = $this->userWithRole('admin-pc', ['units.view-own', 'units.view-global'], 7);
        $adminPc->setRelation('organizationalUnit', $this->unit(7, 'pc'));

        $this->assertFalse($adminPc->hasPermissionTo('units.view-global'));
        $this->assertFalse($adminPc->canViewAllOrganizationalUnits());
        $this->assertFalse($adminPc->canAccessOrganizationalUnit($this->unit(8, 'pc')));
    }

    public function test_gate_rejects_admin_pc_global_permission_and_policy_rejects_other_units(): void
    {
        $adminPc = $this->userWithRole('admin-pc', ['units.view-own', 'units.view-global'], 7);
        $adminPc->setRelation('organizationalUnit', $this->unit(7, 'pc'));
        $gate = Gate::forUser($adminPc);

        $this->assertTrue($gate->allows('units.view-own'));
        $this->assertFalse($gate->allows('units.view-global'));
        $this->assertTrue($gate->allows('view', $this->unit(7, 'pc')));
        $this->assertFalse($gate->allows('view', $this->unit(8, 'pc')));
        $this->assertFalse($gate->allows('view', $this->unit(30, 'pac')));
    }

    public function test_user_without_unit_permission_is_denied_and_query_is_empty(): void
    {
        $adminPc = $this->userWithRole('admin-pc', [], 7);
        $adminPc->setRelation('organizationalUnit', $this->unit(7, 'pc'));

        $this->assertFalse((new OrganizationalUnitPolicy)->viewAny($adminPc));
        $this->assertFalse($adminPc->canAccessOrganizationalUnit($this->unit(7, 'pc')));

        $query = OrganizationalUnit::query()->visibleTo($adminPc);
        $this->assertStringContainsString('0 = 1', $query->toSql());
        $this->assertFalse(Gate::forUser($adminPc)->allows('viewAny', OrganizationalUnit::class));
    }

    public function test_pac_role_has_no_phase_one_permission_even_if_legacy_links_exist(): void
    {
        foreach (['admin-pac', 'admin-pk'] as $roleSlug) {
            $futureAdmin = $this->userWithRole($roleSlug, ['dashboard.view', 'units.view-global'], 12);

            $this->assertFalse($futureAdmin->hasPermissionTo('dashboard.view'));
            $this->assertFalse($futureAdmin->canViewAllOrganizationalUnits());
        }
    }

    /** @param array<int, string> $permissionSlugs */
    private function userWithRole(string $roleSlug, array $permissionSlugs, int $unitId): User
    {
        $permissions = new Collection(array_map(
            fn (string $slug) => Permission::make(['slug' => $slug]),
            $permissionSlugs,
        ));
        $role = Role::make(['slug' => $roleSlug]);
        $role->setRelation('permissions', $permissions);

        $user = User::make([
            'is_active' => true,
            'organizational_unit_id' => $unitId,
        ]);
        $user->setRelation('roles', new Collection([$role]));

        return $user;
    }

    private function unit(int $id, string $type): OrganizationalUnit
    {
        $unit = new OrganizationalUnit;
        $unit->forceFill(['id' => $id, 'type' => $type, 'is_active' => true]);

        return $unit;
    }
}
