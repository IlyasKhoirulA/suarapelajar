<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleType;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Blade;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArticleTaxonomyManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.');
        }

        parent::setUp();
    }

    public function test_super_admin_can_create_global_and_unit_scoped_categories_and_types(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc']);
        $superAdmin = $this->userWithRole('super-admin', null, [
            'units.view-global', 'content.view', 'content.create', 'content.update',
        ]);

        foreach ([
            ['kategori', 'article_categories', 'Kategori Global', 'kategori-global', null],
            ['kategori', 'article_categories', 'Kategori Unit', 'kategori-unit', $unit->id],
            ['jenis', 'article_types', 'Jenis Global', 'jenis-global', null],
            ['jenis', 'article_types', 'Jenis Unit', 'jenis-unit', $unit->id],
        ] as [$kind, $table, $name, $slug, $unitId]) {
            $response = $this->actingAs($superAdmin)->post(route($this->routePrefix($kind).'.store'), [
                'name' => $name,
                'slug' => $slug,
                'description' => 'Deskripsi opsional',
                'is_active' => 1,
                'organizational_unit_id' => $unitId,
            ]);

            $response->assertRedirect(route($this->routePrefix($kind).'.index'));
            $this->assertDatabaseHas($table, [
                'name' => $name,
                'slug' => $slug,
                'organizational_unit_id' => $unitId,
            ]);
        }
    }

    public function test_super_admin_can_manage_global_and_cross_unit_records(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc']);
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => null]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id]);
        $superAdmin = $this->userWithRole('super-admin', null, [
            'units.view-global', 'content.view', 'content.update',
        ]);

        $this->actingAs($superAdmin)
            ->put(route('admin.article-categories.update', $category), [
                'name' => 'Kategori Global Diubah',
                'slug' => 'kategori-global-diubah',
                'is_active' => 1,
                'organizational_unit_id' => null,
            ])
            ->assertRedirect(route('admin.article-categories.index'));

        $this->put(route('admin.article-types.update', $type), [
            'name' => 'Jenis Unit Diubah',
            'slug' => 'jenis-unit-diubah',
            'is_active' => 1,
            'organizational_unit_id' => $unit->id,
        ])->assertRedirect(route('admin.article-types.index'));

        $this->assertDatabaseHas('article_categories', [
            'id' => $category->id,
            'name' => 'Kategori Global Diubah',
            'organizational_unit_id' => null,
        ]);
        $this->assertDatabaseHas('article_types', [
            'id' => $type->id,
            'name' => 'Jenis Unit Diubah',
            'organizational_unit_id' => $unit->id,
        ]);
    }

    public function test_category_in_use_by_active_article_cannot_be_deleted(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $unit->id]);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $category->id,
        ]);

        try {
            $category->delete();
            $this->fail('Kategori yang digunakan artikel aktif seharusnya tidak dapat dihapus.');
        } catch (DomainException $exception) {
            $this->assertSame('Kategori yang masih digunakan artikel tidak dapat dihapus.', $exception->getMessage());
        }

        $this->assertDatabaseHas('article_categories', ['id' => $category->id]);
    }

    public function test_category_used_only_by_soft_deleted_article_cannot_be_deleted(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $unit->id]);
        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_category_id' => $category->id,
        ]);
        $article->delete();

        try {
            $category->delete();
            $this->fail('Kategori yang hanya digunakan artikel soft-deleted seharusnya tidak dapat dihapus.');
        } catch (DomainException $exception) {
            $this->assertSame('Kategori yang masih digunakan artikel tidak dapat dihapus.', $exception->getMessage());
        }

        $this->assertDatabaseHas('article_categories', ['id' => $category->id]);
        $this->assertSoftDeleted('articles', ['id' => $article->id]);
    }

    public function test_type_in_use_by_active_article_cannot_be_deleted(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id]);
        Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_type_id' => $type->id,
        ]);

        try {
            $type->delete();
            $this->fail('Jenis yang digunakan artikel aktif seharusnya tidak dapat dihapus.');
        } catch (DomainException $exception) {
            $this->assertSame('Jenis artikel yang masih digunakan tidak dapat dihapus.', $exception->getMessage());
        }

        $this->assertDatabaseHas('article_types', ['id' => $type->id]);
    }

    public function test_type_used_only_by_soft_deleted_article_cannot_be_deleted(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id]);
        $article = Article::factory()->create([
            'organizational_unit_id' => $unit->id,
            'article_type_id' => $type->id,
        ]);
        $article->delete();

        try {
            $type->delete();
            $this->fail('Jenis yang hanya digunakan artikel soft-deleted seharusnya tidak dapat dihapus.');
        } catch (DomainException $exception) {
            $this->assertSame('Jenis artikel yang masih digunakan tidak dapat dihapus.', $exception->getMessage());
        }

        $this->assertDatabaseHas('article_types', ['id' => $type->id]);
        $this->assertSoftDeleted('articles', ['id' => $article->id]);
    }

    public function test_taxonomy_navigation_visibility_matches_roles_permissions_and_scope(): void
    {
        $activePcUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $superAdmin = $this->userWithRole('super-admin', null, [
            'dashboard.view', 'units.view-global', 'content.view',
        ]);
        $superAdminPanel = $this->renderPanelFor($superAdmin);
        $this->assertStringContainsString('Kategori Artikel', $superAdminPanel);
        $this->assertStringContainsString('Jenis Artikel', $superAdminPanel);

        $adminPc = $this->userWithRole('admin-pc', $activePcUnit, [
            'dashboard.view', 'units.view-own', 'content.view',
        ]);
        $adminPcPanel = $this->renderPanelFor($adminPc->fresh());
        $this->assertStringContainsString('Kategori Artikel', $adminPcPanel);
        $this->assertStringContainsString('Jenis Artikel', $adminPcPanel);

        $contentViewPermission = Permission::query()->where('slug', 'content.view')->firstOrFail();
        Role::query()->where('slug', 'admin-pc')->firstOrFail()->permissions()->detach($contentViewPermission);
        $adminPcPanelWithoutView = $this->renderPanelFor($adminPc->fresh());
        $this->assertStringNotContainsString('Kategori Artikel', $adminPcPanelWithoutView);
        $this->assertStringNotContainsString('Jenis Artikel', $adminPcPanelWithoutView);

        foreach ([['admin-pac', 'pac'], ['admin-pk', 'pk']] as [$roleSlug, $unitType]) {
            $unit = OrganizationalUnit::factory()->create(['type' => $unitType, 'is_active' => true]);
            $user = $this->userWithRole($roleSlug, $unit, [
                'dashboard.view', 'units.view-own', 'units.view-global', 'content.view',
            ]);

            $panel = $this->renderPanelFor($user);
            $this->assertStringNotContainsString('Kategori Artikel', $panel);
            $this->assertStringNotContainsString('Jenis Artikel', $panel);
        }
    }

    public function test_admin_pc_can_create_own_data_but_request_cannot_assign_another_unit(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $adminPc = $this->userWithRole('admin-pc', $ownUnit, [
            'units.view-own', 'content.view', 'content.create', 'content.update',
        ]);

        foreach ([['kategori', 'article_categories'], ['jenis', 'article_types']] as [$kind, $table]) {
            $response = $this->actingAs($adminPc)->post(route($this->routePrefix($kind).'.store'), [
                'name' => 'Data Tamper '.fake()->unique()->numerify('####'),
                'slug' => 'data-tamper-'.fake()->unique()->numerify('####'),
                'is_active' => 1,
                'organizational_unit_id' => $otherUnit->id,
            ]);
            $response->assertSessionHasErrors('organizational_unit_id');
            $this->assertDatabaseMissing($table, ['organizational_unit_id' => $otherUnit->id]);

            $response = $this->post(route($this->routePrefix($kind).'.store'), [
                'name' => 'Data Sendiri '.fake()->unique()->numerify('####'),
                'slug' => 'data-sendiri-'.fake()->unique()->numerify('####'),
                'is_active' => 1,
            ]);
            $response->assertRedirect(route($this->routePrefix($kind).'.index'));
            $this->assertDatabaseHas($table, ['organizational_unit_id' => $ownUnit->id]);
        }
    }

    public function test_admin_pc_cannot_edit_global_or_other_unit_records_by_manipulating_id(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $adminPc = $this->userWithRole('admin-pc', $ownUnit, [
            'units.view-own', 'content.view', 'content.update',
        ]);

        foreach ([
            ['kategori', ArticleCategory::factory()->create(['organizational_unit_id' => null])],
            ['kategori', ArticleCategory::factory()->create(['organizational_unit_id' => $otherUnit->id])],
            ['jenis', ArticleType::factory()->create(['organizational_unit_id' => null])],
            ['jenis', ArticleType::factory()->create(['organizational_unit_id' => $otherUnit->id])],
        ] as [$kind, $record]) {
            $this->actingAs($adminPc)
                ->get(route($this->routePrefix($kind).'.edit', $record))
                ->assertNotFound();

            $this->put(route($this->routePrefix($kind).'.update', $record), [
                'name' => 'Tidak boleh diubah',
                'slug' => 'tidak-boleh-diubah-'.fake()->unique()->numerify('####'),
                'is_active' => 1,
            ])->assertNotFound();
        }
    }

    public function test_admin_pc_can_edit_and_toggle_only_own_unit_records(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $unit->id]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id]);
        $adminPc = $this->userWithRole('admin-pc', $unit, [
            'units.view-own', 'content.view', 'content.create', 'content.update',
        ]);

        foreach ([['kategori', $category, 'article_categories'], ['jenis', $type, 'article_types']] as [$kind, $record, $table]) {
            $this->actingAs($adminPc)->put(route($this->routePrefix($kind).'.update', $record), [
                'name' => $record->name.' Diperbarui',
                'slug' => $record->slug.'-baru',
                'description' => 'Diperbarui',
                'is_active' => 1,
            ])->assertRedirect(route($this->routePrefix($kind).'.index'));

            $this->assertDatabaseHas($table, [
                'id' => $record->id,
                'organizational_unit_id' => $unit->id,
                'name' => $record->name.' Diperbarui',
            ]);

            $this->patch(route($this->routePrefix($kind).'.status', $record), ['is_active' => 0])
                ->assertRedirect(route($this->routePrefix($kind).'.index'));
            $this->assertDatabaseHas($table, ['id' => $record->id, 'is_active' => false]);
        }
    }

    public function test_admin_pc_list_contains_only_records_from_own_unit(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $ownCategory = ArticleCategory::factory()->create(['organizational_unit_id' => $unit->id]);
        $ownType = ArticleType::factory()->create(['organizational_unit_id' => $unit->id]);
        $globalCategory = ArticleCategory::factory()->create(['name' => 'Kategori Global Rahasia', 'organizational_unit_id' => null]);
        $otherType = ArticleType::factory()->create(['name' => 'Jenis Unit Lain', 'organizational_unit_id' => $otherUnit->id]);
        $adminPc = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view', 'content.update']);

        $this->actingAs($adminPc)->get(route('admin.article-categories.index'))
            ->assertOk()
            ->assertSee($ownCategory->name)
            ->assertDontSee($globalCategory->name);

        $this->get(route('admin.article-types.index'))
            ->assertOk()
            ->assertSee($ownType->name)
            ->assertDontSee($otherType->name);
    }

    public function test_admin_pac_and_admin_pk_are_denied_from_taxonomy_routes(): void
    {
        foreach ([['admin-pac', 'pac'], ['admin-pk', 'pk']] as [$role, $unitType]) {
            $unit = OrganizationalUnit::factory()->create(['type' => $unitType, 'is_active' => true]);
            $user = $this->userWithRole($role, $unit, [
                'units.view-own', 'units.view-global', 'content.view', 'content.create', 'content.update',
            ]);

            $this->actingAs($user)
                ->get(route('admin.article-categories.index'))
                ->assertForbidden();
            $this->get(route('admin.article-types.index'))->assertForbidden();
        }
    }

    public function test_duplicate_slugs_are_rejected_globally_within_each_taxonomy(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        ArticleCategory::factory()->create(['organizational_unit_id' => $otherUnit->id, 'slug' => 'slug-global-category']);
        ArticleType::factory()->create(['organizational_unit_id' => $otherUnit->id, 'slug' => 'slug-global-type']);
        $adminPc = $this->userWithRole('admin-pc', $ownUnit, ['units.view-own', 'content.create']);

        $this->actingAs($adminPc)->post(route('admin.article-categories.store'), [
            'name' => 'Kategori Duplikat', 'slug' => 'slug-global-category', 'is_active' => 1,
        ])->assertSessionHasErrors('slug');

        $this->post(route('admin.article-types.store'), [
            'name' => 'Jenis Duplikat', 'slug' => 'slug-global-type', 'is_active' => 1,
        ])->assertSessionHasErrors('slug');
    }

    public function test_used_taxonomy_cannot_be_deleted_and_inactive_data_cannot_be_assigned_to_new_articles(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = ArticleCategory::factory()->create(['organizational_unit_id' => $unit->id, 'is_active' => false]);
        $type = ArticleType::factory()->create(['organizational_unit_id' => $unit->id, 'is_active' => false]);
        $article = Article::factory()->create(['organizational_unit_id' => $unit->id]);
        $article->article_category_id = $category->id;
        $article->article_type_id = $type->id;

        try {
            $article->save();
            $this->fail('Kategori dan jenis nonaktif tidak boleh ditugaskan ke artikel baru.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('article_category_id', $exception->errors());
        }

        $this->assertFalse(ArticleCategory::query()->availableForUnit($unit)->whereKey($category->id)->exists());
        $this->assertFalse(ArticleType::query()->availableForUnit($unit)->whereKey($type->id)->exists());

        $category->is_active = true;
        $category->save();
        $type->is_active = true;
        $type->save();
        $article->article_category_id = $category->id;
        $article->article_type_id = $type->id;
        $article->save();
        $article->delete();

        $this->delete(route('admin.article-categories.update', $category))->assertMethodNotAllowed();
        $this->delete(route('admin.article-types.update', $type))->assertMethodNotAllowed();
        $this->assertSoftDeleted('articles', ['id' => $article->id]);
        $this->assertDatabaseHas('article_categories', ['id' => $category->id]);
        $this->assertDatabaseHas('article_types', ['id' => $type->id]);
    }

    public function test_super_admin_search_and_pagination_remain_global_and_keep_query_string(): void
    {
        $unitOne = OrganizationalUnit::factory()->create();
        $unitTwo = OrganizationalUnit::factory()->create();
        ArticleCategory::factory()->create(['name' => 'Target Category', 'slug' => 'target-category', 'organizational_unit_id' => $unitOne->id]);
        ArticleCategory::factory()->create(['name' => 'Target Another', 'slug' => 'target-another', 'organizational_unit_id' => $unitTwo->id]);
        ArticleCategory::factory()->count(11)->create(['organizational_unit_id' => $unitOne->id]);
        $superAdmin = $this->userWithRole('super-admin', null, ['units.view-global', 'content.view']);

        $this->actingAs($superAdmin)
            ->get(route('admin.article-categories.index', ['search' => 'Target']))
            ->assertOk()
            ->assertSee('Target Category')
            ->assertSee('Target Another');

        $this->get(route('admin.article-categories.index'))
            ->assertOk()
            ->assertSee('page=2');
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

    private function routePrefix(string $kind): string
    {
        return $kind === 'kategori' ? 'admin.article-categories' : 'admin.article-types';
    }

    private function renderPanelFor(User $user): string
    {
        $this->actingAs($user);

        return Blade::render('<x-admin.panel-layout :identity="$identity" page-title="Audit">Isi</x-admin.panel-layout>', [
            'identity' => [
                'name' => $user->name,
                'initials' => 'U',
                'role' => 'Admin pengujian',
                'unit' => 'Cakupan pengujian',
            ],
        ]);
    }
}
