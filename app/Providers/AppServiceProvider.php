<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleType;
use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use App\Policies\ArticleCategoryPolicy;
use App\Policies\ArticlePolicy;
use App\Policies\ArticleTypePolicy;
use App\Policies\EventPolicy;
use App\Policies\NewsCategoryPolicy;
use App\Models\GalleryAlbum;
use App\Policies\GalleryAlbumPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ($this->app->environment('testing')) {
            $connections = $this->app['config']->get('database.connections', []);

            $this->app['config']->set('database.connections', [
                'mysql_testing' => $connections['mysql_testing'] ?? null,
            ]);
        }
    }

    public function boot(): void
    {
        Gate::policy(Article::class, ArticlePolicy::class);
        Gate::policy(ArticleCategory::class, ArticleCategoryPolicy::class);
        Gate::policy(ArticleType::class, ArticleTypePolicy::class);
        Gate::policy(Category::class, NewsCategoryPolicy::class);
        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(GalleryAlbum::class, GalleryAlbumPolicy::class);

        Gate::before(function (User $user, string $ability): ?bool {
            if (! str_contains($ability, '.')) {
                return null;
            }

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
