<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ArticlePolicyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.');
        }

        parent::setUp();
    }

    public function test_super_admin_with_global_access_can_view_articles_across_units(): void
    {
        $unitOne = OrganizationalUnit::factory()->create();
        $unitTwo = OrganizationalUnit::factory()->create();
        $article = Article::factory()->create(['organizational_unit_id' => $unitTwo->id]);
        $superAdmin = $this->userWithRole('super-admin', null, ['units.view-global', 'content.view']);

        $this->assertTrue(Gate::forUser($superAdmin)->allows('viewAny', Article::class));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('view', $article));
        $this->assertNotSame($unitOne->id, $article->organizational_unit_id);
    }

    public function test_super_admin_without_required_permission_is_denied(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $article = Article::factory()->create(['organizational_unit_id' => $unit->id]);
        $superAdmin = $this->userWithRole('super-admin', null, ['units.view-global']);

        $this->assertFalse(Gate::forUser($superAdmin)->allows('viewAny', Article::class));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('view', $article));
        $this->assertFalse(Gate::forUser($superAdmin)->allows('update', $article));
    }

    public function test_admin_pc_can_view_and_update_articles_in_own_active_pc_unit(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $article = Article::factory()->create(['organizational_unit_id' => $unit->id]);
        $adminPc = $this->userWithRole('admin-pc', $unit, [
            'units.view-own', 'content.view', 'content.update',
        ]);

        $this->assertTrue(Gate::forUser($adminPc)->allows('viewAny', Article::class));
        $this->assertTrue(Gate::forUser($adminPc)->allows('view', $article));
        $this->assertTrue(Gate::forUser($adminPc)->allows('update', $article));
    }

    public function test_admin_pc_is_denied_for_articles_in_another_unit(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $article = Article::factory()->create(['organizational_unit_id' => $otherUnit->id]);
        $adminPc = $this->userWithRole('admin-pc', $ownUnit, [
            'units.view-own', 'content.view', 'content.update', 'content.publish', 'content.archive',
        ]);

        $this->assertFalse(Gate::forUser($adminPc)->allows('view', $article));
        $this->assertFalse(Gate::forUser($adminPc)->allows('update', $article));
        $this->assertFalse(Gate::forUser($adminPc)->allows('publish', $article));
        $this->assertFalse(Gate::forUser($adminPc)->allows('archive', $article));
    }

    public function test_admin_pc_cannot_delete_articles_even_with_content_delete_permission(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $article = Article::factory()->create(['organizational_unit_id' => $unit->id]);
        $adminPc = $this->userWithRole('admin-pc', $unit, [
            'units.view-own', 'content.delete', 'content.view',
        ]);

        $this->assertFalse(Gate::forUser($adminPc)->allows('delete', $article));
    }

    public function test_admin_pac_and_admin_pk_are_denied_for_all_policy_operations(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pac']);
        $article = Article::factory()->create(['organizational_unit_id' => $unit->id]);
        $abilities = ['viewAny', 'view', 'create', 'update', 'delete', 'publish', 'archive'];

        foreach (['admin-pac', 'admin-pk'] as $roleSlug) {
            $user = $this->userWithRole($roleSlug, $unit, [
                'units.view-global', 'units.view-own', 'content.view', 'content.create',
                'content.update', 'content.delete', 'content.publish', 'content.archive',
            ]);

            foreach ($abilities as $ability) {
                $arguments = match ($ability) {
                    'viewAny', 'create' => [Article::class],
                    default => [$article],
                };
                $this->assertFalse(Gate::forUser($user)->allows($ability, ...$arguments));
            }
        }
    }

    public function test_generic_permissions_do_not_bypass_policy_scope_or_content_permissions(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $article = Article::factory()->create(['organizational_unit_id' => $otherUnit->id]);
        $adminPc = $this->userWithRole('admin-pc', $ownUnit, [
            'units.view-own', 'update', 'delete', 'publish', 'archive',
        ]);

        $this->assertFalse(Gate::forUser($adminPc)->allows('update', $article));
        $this->assertFalse(Gate::forUser($adminPc)->allows('delete', $article));
        $this->assertFalse(Gate::forUser($adminPc)->allows('publish', $article));
        $this->assertFalse(Gate::forUser($adminPc)->allows('archive', $article));
    }

    public function test_policy_rejects_article_id_from_another_unit_for_resource_abilities(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $article = Article::factory()->create(['organizational_unit_id' => $otherUnit->id]);
        $adminPc = $this->userWithRole('admin-pc', $ownUnit, [
            'units.view-own', 'content.view', 'content.update', 'content.publish', 'content.archive',
        ]);

        foreach (['view', 'update', 'publish', 'archive', 'delete'] as $ability) {
            $this->assertFalse(Gate::forUser($adminPc)->allows($ability, $article));
        }
    }

    public function test_publish_and_archive_require_their_own_permissions(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $article = Article::factory()->create(['organizational_unit_id' => $unit->id]);
        $adminPc = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.update']);

        $this->assertFalse(Gate::forUser($adminPc)->allows('publish', $article));
        $this->assertFalse(Gate::forUser($adminPc)->allows('archive', $article));

        $role = $adminPc->roles()->firstOrFail();
        $permissions = collect(['content.publish', 'content.archive'])->map(fn (string $slug) => Permission::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug],
        ));
        $role->permissions()->syncWithoutDetaching($permissions->pluck('id')->all());

        $this->assertTrue(Gate::forUser($adminPc)->allows('publish', $article));
        $this->assertTrue(Gate::forUser($adminPc)->allows('archive', $article));
    }

    /** @param array<int, string> $permissionSlugs */
    private function userWithRole(string $roleSlug, ?OrganizationalUnit $unit, array $permissionSlugs): User
    {
        $user = User::factory()->create([
            'organizational_unit_id' => $unit?->id,
            'is_active' => true,
        ]);
        $role = Role::query()->create(['name' => $roleSlug, 'slug' => $roleSlug]);
        $permissions = collect($permissionSlugs)->map(fn (string $slug) => Permission::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug],
        ));
        $role->permissions()->sync($permissions->pluck('id')->all());
        $user->roles()->attach($role);

        return $user;
    }
}
