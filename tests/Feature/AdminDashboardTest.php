<?php

namespace Tests\Feature;

use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    public function test_public_route_names_remain_registered(): void
    {
        foreach ([
            'home',
            'news.index',
            'news.show',
            'articles.index',
            'articles.show',
            'events.index',
            'events.show',
            'gallery',
            'profile',
        ] as $routeName) {
            $this->assertNotNull(app('router')->getRoutes()->getByName($routeName));
        }
    }

    public function test_dashboard_shows_placeholder_statistics_and_recent_activity_empty_state(): void
    {
        $admin = $this->adminUser('admin-pc', [
            'dashboard.view',
            'units.view-own',
        ], 7, 'pc');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Selamat datang, Admin SUARA')
            ->assertSee('Total Berita')
            ->assertSee('Total Artikel')
            ->assertSee('Agenda Mendatang')
            ->assertSee('Total Galeri')
            ->assertSee('Data contoh publik tidak dihitung')
            ->assertSee('Belum ada aktivitas')
            ->assertSee('PC IPNU Kabupaten Bandung Barat');
    }

    public function test_admin_pc_sees_only_navigation_allowed_for_pc_permissions(): void
    {
        $admin = $this->adminUser('admin-pc', [
            'dashboard.view',
            'content.view',
            'units.view-own',
        ], 7, 'pc');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Berita')
            ->assertSee('Artikel')
            ->assertSee('Agenda')
            ->assertSee('Galeri')
            ->assertSee('Profil Organisasi')
            ->assertDontSee('Pengguna')
            ->assertDontSee('Pengaturan');
    }

    public function test_admin_pc_can_open_other_safe_placeholders_but_not_user_management(): void
    {
        $admin = $this->adminUser('admin-pc', [
            'dashboard.view',
            'content.view',
            'units.view-own',
        ], 7, 'pc');

        $this->actingAs($admin);

        $this->get('/admin/profil-organisasi')->assertOk();
        $this->get('/admin/pengguna')->assertForbidden();
        $this->get('/admin/pengaturan')->assertNotFound();
    }

    public function test_super_admin_can_open_global_and_user_management_placeholders(): void
    {
        $superAdmin = $this->adminUser('super-admin', [
            'dashboard.view',
            'content.view',
            'units.view-global',
            'users.manage',
        ], 7, 'pc');

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Cakupan global')
            ->assertSee('Pengguna');

        $this->get('/admin/pengguna')
            ->assertOk()
            ->assertSee('Fitur belum tersedia')
            ->assertSee('Tidak ada akun yang dapat dikelola');
    }

    public function test_placeholder_routes_require_authentication_and_permissions(): void
    {
        $routes = [
            ['uri' => '/admin/agenda', 'ability' => 'can:content.view'],
            ['uri' => '/admin/galeri', 'ability' => 'can:content.view'],
            ['uri' => '/admin/profil-organisasi', 'ability' => 'can:viewAny,'.OrganizationalUnit::class],
            ['uri' => '/admin/pengguna', 'ability' => 'can:users.manage'],
        ];

        foreach ($routes as $route) {
            $this->get($route['uri'])->assertRedirect(route('admin.login'));

            $registeredRoute = app('router')->getRoutes()->match(Request::create($route['uri']));
            $middleware = $registeredRoute->gatherMiddleware();

            $this->assertContains('auth', $middleware);
            $this->assertContains('admin.active', $middleware);
            $this->assertContains($route['ability'], $middleware);
        }

        $this->get('/admin/berita')->assertRedirect(route('admin.login'));
        $newsRoute = app('router')->getRoutes()->match(Request::create('/admin/berita'));
        $this->assertContains('auth', $newsRoute->gatherMiddleware());
        $this->assertContains('admin.active', $newsRoute->gatherMiddleware());
    }

    public function test_article_index_uses_authentication_and_article_policy_authorization(): void
    {
        $this->get('/admin/artikel')->assertRedirect(route('admin.login'));

        $adminWithoutContentView = $this->adminUser('admin-pc', [
            'units.view-own',
        ], 7, 'pc');
        $this->actingAs($adminWithoutContentView)->get('/admin/artikel')->assertForbidden();

        $superAdmin = $this->adminUser('super-admin', [
            'units.view-global', 'content.view',
        ], 7, 'pc');
        $this->actingAs($superAdmin)->get('/admin/artikel')->assertOk();

        $adminPc = $this->adminUser('admin-pc', [
            'units.view-own', 'content.view',
        ], 7, 'pc');
        $this->actingAs($adminPc)->get('/admin/artikel')->assertOk();

        foreach ([['admin-pac', 'pac'], ['admin-pk', 'pk']] as [$roleSlug, $unitType]) {
            $admin = $this->adminUser($roleSlug, [
                'units.view-own', 'units.view-global', 'content.view',
            ], 7, $unitType);
            $this->actingAs($admin)->get('/admin/artikel')->assertForbidden();
        }
    }

    public function test_sidebar_drawer_collapse_and_post_logout_are_present(): void
    {
        $admin = $this->adminUser('admin-pc', ['dashboard.view', 'units.view-own'], 7, 'pc');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('id="admin-mobile-open"', false)
            ->assertSee('id="admin-sidebar-collapse"', false)
            ->assertSee('id="admin-sidebar-overlay"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false);
    }

    /** @param array<int, string> $permissionSlugs */
    private function adminUser(string $roleSlug, array $permissionSlugs, int $unitId, string $unitType): User
    {
        $role = Role::make(['slug' => $roleSlug]);
        $role->setRelation('permissions', new Collection(array_map(
            fn (string $slug) => Permission::make(['slug' => $slug]),
            $permissionSlugs,
        )));

        $unit = new OrganizationalUnit;
        $unit->forceFill([
            'id' => $unitId,
            'name' => 'PC IPNU Kabupaten Bandung Barat',
            'type' => $unitType,
            'is_active' => true,
        ]);

        $user = new User([
            'name' => $roleSlug === 'super-admin' ? 'Super Admin' : 'Admin SUARA',
            'email' => 'admin@example.test',
            'organizational_unit_id' => $unitId,
            'is_active' => true,
        ]);
        $user->setRelation('roles', new Collection([$role]));
        $user->setRelation('organizationalUnit', $unit);

        return $user;
    }
}
