<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Collection;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    public function test_admin_login_page_is_available(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Masuk ke dashboard')
            ->assertSee('name="_token"', false);
    }

    public function test_guest_is_redirected_to_admin_login_from_dashboard(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_user_is_redirected_away_from_login_page(): void
    {
        $user = new User(['name' => 'Admin', 'email' => 'admin@example.test', 'is_active' => true]);

        $this->actingAs($user)->get('/admin/login')->assertRedirect('/admin');
    }

    public function test_login_validates_email_before_authentication(): void
    {
        $this->from('/admin/login')
            ->post('/admin/login', ['email' => 'bukan-email', 'password' => 'rahasia'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');
    }

    public function test_inactive_user_is_logged_out_of_admin_area(): void
    {
        $user = new User(['name' => 'Akun Nonaktif', 'email' => 'nonaktif@example.test', 'is_active' => false]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_active_user_without_dashboard_permission_is_forbidden(): void
    {
        $role = Role::make(['slug' => 'admin-pc']);
        $role->setRelation('permissions', new Collection([
            Permission::make(['slug' => 'content.view']),
        ]));
        $user = new User(['name' => 'Admin Terbatas', 'email' => 'terbatas@example.test', 'is_active' => true]);
        $user->setRelation('roles', new Collection([$role]));

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_guest_cannot_access_any_authenticated_admin_route(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_user_can_log_out_using_post(): void
    {
        $user = new User(['name' => 'Admin', 'email' => 'admin@example.test', 'is_active' => true]);

        $this->actingAs($user)
            ->post('/admin/logout')
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('status');

        $this->assertGuest();
    }

    public function test_login_route_uses_rate_limiting_and_web_middleware(): void
    {
        $route = app('router')->getRoutes()->getByName('admin.login.store');
        $webMiddleware = (new Middleware)->getMiddlewareGroups()['web'];

        $this->assertContains('throttle:admin-login', $route->gatherMiddleware());
        $this->assertContains('web', $route->gatherMiddleware());
        $this->assertContains(PreventRequestForgery::class, $webMiddleware);
    }
}
