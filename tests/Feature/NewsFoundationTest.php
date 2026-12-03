<?php

namespace Tests\Feature;

use App\Enums\NewsStatus;
use App\Models\Category;
use App\Models\News;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Policies\NewsPolicy;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NewsFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.');
        }

        parent::setUp();
    }

    public function test_news_and_category_relationships_are_defined(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $user = User::factory()->create(['organizational_unit_id' => $unit->id]);
        $category = Category::factory()->create(['organizational_unit_id' => $unit->id]);
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'user_id' => $user->id,
            'category_id' => $category->id,
        ]);

        $this->assertTrue($news->organizationalUnit->is($unit));
        $this->assertTrue($news->category->is($category));
        $this->assertTrue($news->user->is($user));
        $this->assertTrue($category->organizationalUnit->is($unit));
        $this->assertTrue($category->news->contains($news));
    }

    public function test_visible_to_scope_is_global_for_super_admin_and_limited_for_admin_pc(): void
    {
        $pcOne = OrganizationalUnit::factory()->create();
        $pcTwo = OrganizationalUnit::factory()->create();
        $newsOne = News::factory()->create(['organizational_unit_id' => $pcOne->id]);
        $newsTwo = News::factory()->create(['organizational_unit_id' => $pcTwo->id]);

        $superAdmin = $this->userWithRole('super-admin', null, ['units.view-global', 'content.view']);
        $adminPc = $this->userWithRole('admin-pc', $pcOne, ['units.view-own', 'content.view']);

        $this->assertEqualsCanonicalizing(
            [$newsOne->id, $newsTwo->id],
            News::query()->visibleTo($superAdmin)->pluck('id')->all(),
        );
        $this->assertSame(
            [$newsOne->id],
            News::query()->visibleTo($adminPc)->pluck('id')->all(),
        );
    }

    public function test_admin_pc_cannot_view_other_unit_or_delete_news(): void
    {
        $pcOne = OrganizationalUnit::factory()->create();
        $pcTwo = OrganizationalUnit::factory()->create();
        $news = News::factory()->create(['organizational_unit_id' => $pcTwo->id]);
        $adminPcWithoutDelete = $this->userWithRole('admin-pc', $pcOne, ['units.view-own', 'content.view']);
        $policy = new NewsPolicy;

        $this->assertFalse($adminPcWithoutDelete->hasPermissionTo('content.delete'));
        $this->assertFalse($policy->delete($adminPcWithoutDelete, $news));

        $adminPc = $this->userWithRole('admin-pc', $pcOne, [
            'units.view-own', 'content.view', 'content.delete',
        ]);

        $this->assertFalse($policy->view($adminPc, $news));
        $this->assertFalse($policy->delete($adminPc, $news));
        $this->assertFalse($policy->delete(
            $this->userWithRole('admin-pc', $pcTwo, ['units.view-own', 'content.delete']),
            $news,
        ));
        $this->assertFalse($policy->canCreateForUnit($adminPc, $pcTwo));
        $this->assertTrue($policy->canCreateForUnit(
            $this->userWithRole('admin-pc', $pcOne, ['units.view-own', 'content.create']),
            $pcOne,
        ));
    }

    public function test_super_admin_requires_delete_permission_and_global_scope_permission(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $news = News::factory()->create(['organizational_unit_id' => $unit->id]);
        $policy = new NewsPolicy;
        $withoutDelete = $this->userWithRole('super-admin', null, ['units.view-global', 'content.view']);

        $this->assertFalse($policy->delete($withoutDelete, $news));

        $withDelete = $this->userWithRole('super-admin', null, [
            'units.view-global', 'content.delete', 'content.view',
        ]);

        $this->assertTrue($policy->delete($withDelete, $news));
        $this->assertTrue(Gate::forUser($withDelete)->allows('delete', $news));

        $withoutGlobalScope = $this->userWithRole('super-admin', null, ['content.view']);
        $this->assertFalse($policy->viewAny($withoutGlobalScope));
        $this->assertSame([], News::query()->visibleTo($withoutGlobalScope)->pluck('id')->all());
    }

    public function test_pac_and_pk_are_denied_even_if_permission_rows_are_assigned(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pac']);
        $news = News::factory()->create(['organizational_unit_id' => $unit->id]);
        $policy = new NewsPolicy;

        foreach (['admin-pac', 'admin-pk'] as $role) {
            $user = $this->userWithRole($role, $unit, [
                'units.view-global', 'units.view-own', 'content.view', 'content.create', 'content.update', 'content.publish', 'content.archive', 'content.delete',
            ]);

            $this->assertFalse($policy->viewAny($user));
            $this->assertFalse($policy->view($user, $news));
            $this->assertFalse($policy->create($user));
            $this->assertFalse(News::query()->visibleTo($user)->exists());
        }
    }

    public function test_only_due_published_news_are_in_published_scope(): void
    {
        $unit = OrganizationalUnit::factory()->create();

        $draft = News::factory()->create(['organizational_unit_id' => $unit->id]);
        $archived = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => NewsStatus::Archived,
            'published_at' => now()->subDay(),
        ]);
        $future = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => NewsStatus::Published,
            'published_at' => now()->addDay(),
        ]);
        $due = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'status' => NewsStatus::Published,
            'published_at' => now()->subMinute(),
        ]);

        $publishedIds = News::query()->published()->pluck('id')->all();

        $this->assertSame([$due->id], $publishedIds);
        $this->assertContains($draft->id, News::query()->drafts()->pluck('id')->all());
        $this->assertContains($archived->id, News::query()->archived()->pluck('id')->all());
        $this->assertNotContains($future->id, $publishedIds);
    }

    public function test_news_rejects_category_owned_by_another_unit(): void
    {
        $unitOne = OrganizationalUnit::factory()->create();
        $unitTwo = OrganizationalUnit::factory()->create();
        $unitCategory = Category::factory()->create(['organizational_unit_id' => $unitTwo->id]);
        $sharedCategory = Category::factory()->create(['organizational_unit_id' => null]);

        $this->expectException(ValidationException::class);
        News::factory()->create([
            'organizational_unit_id' => $unitOne->id,
            'category_id' => $unitCategory->id,
        ]);
    }

    public function test_news_accepts_shared_category(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $sharedCategory = Category::factory()->create(['organizational_unit_id' => null]);

        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'category_id' => $sharedCategory->id,
        ]);

        $this->assertSame($sharedCategory->id, $news->category_id);
        $this->assertSame(
            [$sharedCategory->id],
            Category::query()->forUnit($unit)->pluck('id')->all(),
        );
    }

    public function test_news_can_have_no_category(): void
    {
        $news = News::factory()->create([
            'organizational_unit_id' => OrganizationalUnit::factory()->create()->id,
            'category_id' => null,
        ]);

        $this->assertNull($news->category_id);
    }

    public function test_soft_deleted_news_is_hidden_and_keeps_its_slug_reserved(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'slug' => 'slug-tetap-terpakai',
        ]);
        $news->delete();

        $this->assertFalse(News::query()->whereKey($news->id)->exists());
        $this->assertTrue(News::withTrashed()->whereKey($news->id)->exists());

        $this->expectException(QueryException::class);
        News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'slug' => 'slug-tetap-terpakai',
        ]);
    }

    public function test_category_in_use_cannot_be_deleted_through_eloquent(): void
    {
        $category = Category::factory()->create();
        News::factory()->create([
            'organizational_unit_id' => $category->organizational_unit_id
                ?? OrganizationalUnit::factory()->create()->id,
            'category_id' => $category->id,
        ]);

        $this->expectException(\DomainException::class);
        $category->delete();
    }

    public function test_category_used_by_soft_deleted_news_cannot_be_deleted_through_eloquent(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $category = Category::factory()->create(['organizational_unit_id' => null]);
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'category_id' => $category->id,
        ]);
        $news->delete();

        $this->expectException(\DomainException::class);
        $category->delete();
    }

    public function test_database_restricts_deleting_category_referenced_by_active_news(): void
    {
        $category = $this->categoryWithNews();

        $this->expectException(QueryException::class);
        DB::table('categories')->where('id', $category->id)->delete();
    }

    public function test_database_restricts_deleting_category_referenced_by_soft_deleted_news(): void
    {
        $category = $this->categoryWithNews(softDeleted: true);

        $this->expectException(QueryException::class);
        DB::table('categories')->where('id', $category->id)->delete();
    }

    private function userWithRole(string $roleSlug, ?OrganizationalUnit $unit, array $permissionSlugs): User
    {
        $user = User::factory()->create([
            'organizational_unit_id' => $unit?->id,
            'is_active' => true,
        ]);
        $role = Role::query()->firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => $roleSlug, 'description' => null],
        );
        $permissions = collect($permissionSlugs)->map(fn (string $slug) => Permission::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug, 'description' => null],
        ));

        $role->permissions()->sync($permissions->pluck('id')->all());
        $user->roles()->attach($role);

        return $user;
    }

    private function categoryWithNews(bool $softDeleted = false): Category
    {
        $unit = OrganizationalUnit::factory()->create();
        $category = Category::factory()->create(['organizational_unit_id' => null]);
        $news = News::factory()->create([
            'organizational_unit_id' => $unit->id,
            'category_id' => $category->id,
        ]);

        if ($softDeleted) {
            $news->delete();
        }

        return $category;
    }
}
