<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\NewsCategoryController;
use App\Models\Category;
use App\Models\News;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class NewsCategoryManagementTest extends TestCase
{
    use DatabaseTransactions;

    private string $temporaryViews;

    protected function setUp(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql tidak tersedia untuk pengujian MySQL terisolasi.');
        }

        parent::setUp();

        $this->temporaryViews = sys_get_temp_dir().DIRECTORY_SEPARATOR.'news-category-views-'.uniqid();
        $viewDirectory = $this->temporaryViews.DIRECTORY_SEPARATOR.'admin'.DIRECTORY_SEPARATOR.'news-categories';
        File::ensureDirectoryExists($viewDirectory);
        File::put($viewDirectory.DIRECTORY_SEPARATOR.'index.blade.php', '@foreach ($categories as $category){{ $category->name }}@endforeach');
        File::put($viewDirectory.DIRECTORY_SEPARATOR.'form.blade.php', '{{ $category->name }}@foreach ($units as $unit){{ $unit->name }}@endforeach');
        View::addLocation($this->temporaryViews);

        Route::get('/test-admin/news-categories', [NewsCategoryController::class, 'index'])->middleware(['auth', StartSession::class])
            ->name('admin.news-categories.index');
        Route::get('/test-admin/news-categories/create', [NewsCategoryController::class, 'create'])->middleware(['auth', StartSession::class])
            ->name('admin.news-categories.create');
        Route::post('/test-admin/news-categories', [NewsCategoryController::class, 'store'])->middleware(['auth', StartSession::class])
            ->name('admin.news-categories.store');
        Route::get('/test-admin/news-categories/{category}/edit', [NewsCategoryController::class, 'edit'])->whereNumber('category')->middleware(['auth', StartSession::class])
            ->name('admin.news-categories.edit');
        Route::put('/test-admin/news-categories/{category}', [NewsCategoryController::class, 'update'])->whereNumber('category')->middleware(['auth', StartSession::class])
            ->name('admin.news-categories.update');
        Route::patch('/test-admin/news-categories/{category}/active', [NewsCategoryController::class, 'toggleActive'])->whereNumber('category')->middleware(['auth', StartSession::class])
            ->name('admin.news-categories.active');
        Route::getRoutes()->refreshNameLookups();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temporaryViews);

        parent::tearDown();
    }

    public function test_index_search_and_pagination_follow_super_admin_and_admin_pc_scopes(): void
    {
        $ownUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        Category::factory()->create(['name' => 'Target Global', 'slug' => 'target-global', 'organizational_unit_id' => null]);
        $own = Category::factory()->create(['name' => 'Target Milik PC', 'slug' => 'target-milik-pc', 'organizational_unit_id' => $ownUnit->id]);
        $other = Category::factory()->create(['name' => 'Rahasia Unit Lain', 'slug' => 'rahasia-unit-lain', 'organizational_unit_id' => $otherUnit->id]);

        $adminPc = $this->userWithRole('admin-pc', $ownUnit, ['units.view-own', 'content.view']);
        $this->actingAs($adminPc)->get(route('admin.news-categories.index', ['search' => 'Target']))
            ->assertOk()
            ->assertSee($own->name)
            ->assertDontSee('Target Global')
            ->assertDontSee($other->name);

        $superAdmin = $this->userWithRole('super-admin', null, ['units.view-global', 'content.view']);
        $this->actingAs($superAdmin)->get(route('admin.news-categories.index', ['search' => 'Target']))
            ->assertOk()
            ->assertSee('Target Global')
            ->assertSee($own->name);

        Category::factory()->count(11)->create();
        $this->get(route('admin.news-categories.index'))->assertOk()->assertSee('page=2');
    }

    public function test_super_admin_can_create_global_and_active_unit_categories_with_global_unique_slugs(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        Category::factory()->create(['slug' => 'kategori-baru']);
        $superAdmin = $this->userWithRole('super-admin', null, [
            'units.view-global', 'content.create', 'content.view', 'content.update',
        ]);

        $this->actingAs($superAdmin)->post(route('admin.news-categories.store'), [
            'name' => 'Kategori Baru', 'description' => 'Global', 'is_active' => 1, 'organizational_unit_id' => null,
        ])->assertRedirect(route('admin.news-categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Kategori Baru', 'slug' => 'kategori-baru-2', 'organizational_unit_id' => null]);

        $this->post(route('admin.news-categories.store'), [
            'name' => 'Kategori Unit', 'is_active' => 1, 'organizational_unit_id' => $unit->id,
        ])->assertRedirect(route('admin.news-categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Kategori Unit', 'slug' => 'kategori-unit', 'organizational_unit_id' => $unit->id]);
    }

    public function test_super_admin_cannot_assign_inactive_or_missing_units(): void
    {
        $inactiveUnit = OrganizationalUnit::factory()->create(['is_active' => false]);
        $superAdmin = $this->userWithRole('super-admin', null, ['units.view-global', 'content.create']);

        $this->actingAs($superAdmin)->post(route('admin.news-categories.store'), [
            'name' => 'Unit Nonaktif', 'is_active' => 1, 'organizational_unit_id' => $inactiveUnit->id,
        ])->assertSessionHasErrors('organizational_unit_id');

        $this->post(route('admin.news-categories.store'), [
            'name' => 'Unit Tidak Ada', 'is_active' => 1, 'organizational_unit_id' => 99999999,
        ])->assertSessionHasErrors('organizational_unit_id');
    }

    public function test_admin_pc_uses_own_unit_and_rejects_tampered_scope(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $adminPc = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.create']);

        $this->actingAs($adminPc)->post(route('admin.news-categories.store'), [
            'name' => 'Kategori PC', 'is_active' => 1,
        ])->assertRedirect(route('admin.news-categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Kategori PC', 'organizational_unit_id' => $unit->id]);

        $this->post(route('admin.news-categories.store'), [
            'name' => 'Kategori Tamper', 'is_active' => 1, 'organizational_unit_id' => $otherUnit->id,
        ])->assertSessionHasErrors('organizational_unit_id');
        $this->assertDatabaseMissing('categories', ['name' => 'Kategori Tamper']);
    }

    public function test_edit_and_update_are_scoped_and_slug_is_derived_from_name(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $own = Category::factory()->create(['name' => 'Awal', 'slug' => 'awal', 'organizational_unit_id' => $unit->id]);
        $other = Category::factory()->create(['organizational_unit_id' => $otherUnit->id]);
        $adminPc = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view', 'content.update']);

        $this->actingAs($adminPc)->get(route('admin.news-categories.edit', $own))->assertOk();
        $this->put(route('admin.news-categories.update', $own), [
            'name' => 'Nama Baru', 'slug' => 'request-slug-dihiraukan', 'description' => 'Info', 'is_active' => 1,
        ])->assertRedirect(route('admin.news-categories.index'));
        $this->assertDatabaseHas('categories', [
            'id' => $own->id, 'name' => 'Nama Baru', 'slug' => 'nama-baru', 'organizational_unit_id' => $unit->id,
        ]);

        $this->get(route('admin.news-categories.edit', $other))->assertNotFound();
        $this->put(route('admin.news-categories.update', $other), [
            'name' => 'Tidak Boleh', 'is_active' => 1,
        ])->assertNotFound();
    }

    public function test_super_admin_can_edit_category_unit_but_used_category_cannot_be_moved_out_of_compatibility(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = Category::factory()->create(['organizational_unit_id' => $unit->id]);
        $news = News::factory()->create(['organizational_unit_id' => $unit->id, 'category_id' => $category->id]);
        $superAdmin = $this->userWithRole('super-admin', null, ['units.view-global', 'content.view', 'content.update']);

        $this->actingAs($superAdmin)->put(route('admin.news-categories.update', $category), [
            'name' => $category->name, 'description' => 'Updated', 'is_active' => 1, 'organizational_unit_id' => $otherUnit->id,
        ])->assertSessionHasErrors('organizational_unit_id');
        $this->assertDatabaseHas('news', ['id' => $news->id, 'category_id' => $category->id]);
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'organizational_unit_id' => $unit->id]);
    }

    public function test_toggle_changes_only_active_flag_and_cannot_cross_unit(): void
    {
        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $category = Category::factory()->create(['organizational_unit_id' => $unit->id, 'is_active' => true]);
        $other = Category::factory()->create(['organizational_unit_id' => $otherUnit->id, 'is_active' => true]);
        $news = News::factory()->create(['organizational_unit_id' => $unit->id, 'category_id' => $category->id]);
        $adminPc = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.update']);

        $this->actingAs($adminPc)->patch(route('admin.news-categories.active', $category), ['is_active' => 0])
            ->assertRedirect(route('admin.news-categories.index'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_active' => false]);
        $this->assertDatabaseHas('news', ['id' => $news->id, 'category_id' => $category->id]);
        $this->patch(route('admin.news-categories.active', $other), ['is_active' => 0])->assertNotFound();
        $this->assertDatabaseHas('categories', ['id' => $other->id, 'is_active' => true]);
    }

    public function test_pac_pk_and_users_without_management_permissions_are_denied(): void
    {
        $category = Category::factory()->create();
        foreach ([['admin-pac', 'pac'], ['admin-pk', 'pk']] as [$role, $type]) {
            $unit = OrganizationalUnit::factory()->create(['type' => $type, 'is_active' => true]);
            $user = $this->userWithRole($role, $unit, [
                'units.view-own', 'units.view-global', 'content.view', 'content.create', 'content.update',
            ]);
            $this->actingAs($user)->get(route('admin.news-categories.index'))->assertForbidden();
            $this->post(route('admin.news-categories.store'), ['name' => 'Ditolak', 'is_active' => 1])->assertForbidden();
        }

        $unit = OrganizationalUnit::factory()->create(['type' => 'pc', 'is_active' => true]);
        $adminWithoutView = $this->userWithRole('admin-pc', $unit, ['units.view-own']);
        $this->actingAs($adminWithoutView)->get(route('admin.news-categories.index'))->assertForbidden();

        $category = Category::factory()->create([
            'organizational_unit_id' => $unit->id,
            'is_active' => true,
        ]);

        $adminWithoutUpdate = $this->userWithRole('admin-pc', $unit, ['units.view-own', 'content.view']);
        $this->actingAs($adminWithoutUpdate)->patch(route('admin.news-categories.active', $category), ['is_active' => 0])
            ->assertForbidden();
    }

    /** @param array<int, string> $permissions */
    private function userWithRole(string $roleSlug, ?OrganizationalUnit $unit, array $permissions): User
    {
        $user = User::factory()->create(['organizational_unit_id' => $unit?->id, 'is_active' => true]);
        $role = Role::query()->firstOrCreate(['slug' => $roleSlug], ['name' => $roleSlug]);
        $permissionRecords = collect($permissions)->map(fn (string $slug) => Permission::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $slug],
        ));
        $role->permissions()->sync($permissionRecords->pluck('id')->all());
        $user->roles()->attach($role);

        return $user;
    }
}
