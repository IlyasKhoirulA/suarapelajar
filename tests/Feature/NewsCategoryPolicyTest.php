<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class NewsCategoryPolicyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.');
        }

        parent::setUp();
    }

    public function test_super_admin_with_global_scope_can_manage_global_and_cross_unit_categories(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $globalCategory = Category::factory()->create(['organizational_unit_id' => null]);
        $unitCategory = Category::factory()->create(['organizational_unit_id' => $unit->id]);
        $superAdmin = $this->userWithRole('super-admin', null, [
            'units.view-global', 'content.view', 'content.create', 'content.update',
        ]);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('viewAny', Category::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('view', $globalCategory));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('view', $unitCategory));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', Category::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', new Category(['organizational_unit_id' => null])));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('create', new Category(['organizational_unit_id' => $unit->id])));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $globalCategory));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('update', $unitCategory));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('toggleActive', $globalCategory));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('toggleActive', $unitCategory));

        $inactiveUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => false]);
        $this->assertFalse(Gate::forUser($superAdmin)->allows(
            'create',
            new Category(['organizational_unit_id' => $inactiveUnit->id]),
        ));
    }

    public function test_super_admin_without_global_scope_permission_is_denied(): void
    {
        $category = Category::factory()->create(['organizational_unit_id' => null]);
        $superAdmin = $this->userWithRole('super-admin', null, [
            'content.view', 'content.create', 'content.update',
        ]);

        $this->assertFalse(Gate::forUser($superAdmin)->allows('viewAny', Category::class));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('view', $category));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('create', Category::class));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('update', $category));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('toggleActive', $category));
    }

    public function test_admin_pc_with_own_scope_can_manage_categories_in_own_active_pc_unit(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = Category::factory()->create(['organizational_unit_id' => $unit->id]);
        $adminPc = $this->userWithRole('admin-pc', $unit, [
            'units.view-own', 'content.view', 'content.create', 'content.update',
        ]);

        $this->assertTrue(Gate::forUser($adminPc)->allows('viewAny', Category::class));
        $this->assertTrue(Gate::forUser($adminPc)->allows('view', $category));
        $this->assertTrue(Gate::forUser($adminPc)->allows('create', Category::class));
        $this->assertTrue(Gate::forUser($adminPc)->allows('create', new Category(['organizational_unit_id' => $unit->id])));
        $this->assertTrue(Gate::forUser($adminPc)->allows('update', $category));
        $this->assertTrue(Gate::forUser($adminPc)->allows('toggleActive', $category));
    }

    public function test_admin_pc_without_own_scope_permission_is_denied(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = Category::factory()->create(['organizational_unit_id' => $unit->id]);
        $adminPc = $this->userWithRole('admin-pc', $unit, ['content.view', 'content.create', 'content.update']);

        $this->assertFalse(Gate::forUser($adminPc)->allows('viewAny', Category::class));
        $this->assertFalse(Gate::forUser($adminPc)->allows('view', $category));
        $this->assertFalse(Gate::forUser($adminPc)->allows('create', Category::class));
        $this->assertFalse(Gate::forUser($adminPc)->allows('update', $category));
        $this->assertFalse(Gate::forUser($adminPc)->allows('toggleActive', $category));
    }

    public function test_admin_pc_with_inactive_or_non_pc_unit_is_denied_management_scope(): void
    {
        foreach ([['pc', false], ['pac', true]] as [$unitType, $isActive]) {
            $unit = OrganizationalUnit::factory()->create(['type' => $unitType, 'is_active' => $isActive]);
            $category = Category::factory()->create(['organizational_unit_id' => $unit->id]);
            $adminPc = $this->userWithRole('admin-pc', $unit, [
                'units.view-own', 'content.view', 'content.create', 'content.update',
            ]);

            $this->assertFalse(Gate::forUser($adminPc)->allows('viewAny', Category::class));
            $this->assertFalse(Gate::forUser($adminPc)->allows('view', $category));
            $this->assertFalse(Gate::forUser($adminPc)->allows('create', Category::class));
            $this->assertFalse(Gate::forUser($adminPc)->allows('update', $category));
            $this->assertFalse(Gate::forUser($adminPc)->allows('toggleActive', $category));
        }
    }

    public function test_admin_pc_cannot_manage_categories_from_another_unit_or_global_scope(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherCategory = Category::factory()->create(['organizational_unit_id' => $otherUnit->id]);
        $globalCategory = Category::factory()->create(['organizational_unit_id' => null]);
        $adminPc = $this->userWithRole('admin-pc', $ownUnit, [
            'units.view-own', 'content.view', 'content.create', 'content.update',
        ]);

        foreach ([$otherCategory, $globalCategory] as $category) {
            $this->assertFalse(Gate::forUser($adminPc)->allows('view', $category));
            $this->assertFalse(Gate::forUser($adminPc)->allows('update', $category));
            $this->assertFalse(Gate::forUser($adminPc)->allows('toggleActive', $category));
        }
    }

    public function test_admin_pac_and_admin_pk_are_denied_all_news_category_abilities(): void
    {
        $category = Category::factory()->create(['organizational_unit_id' => null]);

        foreach ([['admin-pac', 'pac'], ['admin-pk', 'pk']] as [$roleSlug, $unitType]) {
            $unit = OrganizationalUnit::factory()->create(['type' => $unitType, 'is_active' => true]);
            $user = $this->userWithRole($roleSlug, $unit, [
                'units.view-global', 'units.view-own', 'content.view', 'content.create', 'content.update',
            ]);

            $this->assertFalse(Gate::forUser($user)->allows('viewAny', Category::class));
            $this->assertFalse(Gate::forUser($user)->allows('view', $category));
            $this->assertFalse(Gate::forUser($user)->allows('create', Category::class));
            $this->assertFalse(Gate::forUser($user)->allows('update', $category));
            $this->assertFalse(Gate::forUser($user)->allows('toggleActive', $category));
        }
    }

    public function test_inactive_user_is_denied_news_category_abilities(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = Category::factory()->create(['organizational_unit_id' => $unit->id]);
        $adminPc = $this->userWithRole('admin-pc', $unit, [
            'units.view-own', 'content.view', 'content.create', 'content.update',
        ]);
        $adminPc->is_active = false;

        $this->assertFalse(Gate::forUser($adminPc)->allows('viewAny', Category::class));
        $this->assertFalse(Gate::forUser($adminPc)->allows('view', $category));
        $this->assertFalse(Gate::forUser($adminPc)->allows('create', Category::class));
        $this->assertFalse(Gate::forUser($adminPc)->allows('update', $category));
        $this->assertFalse(Gate::forUser($adminPc)->allows('toggleActive', $category));
    }

    /** @param array<int, string> $permissionSlugs */
    private function userWithRole(string $roleSlug, ?OrganizationalUnit $unit, array $permissionSlugs): User
    {
        $user = User::factory()->create([
            'organizational_unit_id' => $unit?->id,
            'is_active' => true,
        ]);
        $role = Role::query()->firstOrCreate(['slug' => $roleSlug], ['name' => $roleSlug]);
        $permissions = collect($permissionSlugs)->map(fn (string $slug) => Permission::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug],
        ));
        $role->permissions()->sync($permissions->pluck('id')->all());
        $user->roles()->attach($role);

        return $user;
    }
}
