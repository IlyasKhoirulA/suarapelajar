<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->environment('testing')) {
            $connections = $this->app['config']->get('database.connections', []);

            $this->app['config']->set('database.connections', [
                'mysql_testing' => $connections['mysql_testing'] ?? null,
            ]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasPermissionTo($ability) ? true : null;
        });

        RateLimiter::for('admin-login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));
            $key = Str::transliterate($email.'|'.$request->ip());

            return Limit::perMinute(5)
                ->by($key)
                ->response(fn () => back()->withErrors([
                    'email' => 'Terlalu banyak percobaan masuk. Silakan coba kembali sebentar lagi.',
                ]));
        });
    }
}
