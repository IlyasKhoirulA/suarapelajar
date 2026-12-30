<?php

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\ArticleTaxonomyController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\Admin\NewsCategoryController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\GalleryAlbumController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Models\OrganizationalUnit;
use Illuminate\Support\Facades\Route;


Route::get('/', HomeController::class)->name('home');

Route::controller(PortalController::class)->group(function () {
    Route::get('/berita', 'news')->name('news.index');
    Route::get('/berita/{slug}', 'newsDetail')->name('news.show');
    Route::get('/artikel', 'articleIndex')->name('articles.index');
    Route::get('/artikel/{slug}', 'articleDetail')->name('articles.show');
    Route::get('/agenda', 'events')->name('events.index');
    Route::get('/agenda/{slug}', 'eventDetail')->name('events.show');
    Route::get('/galeri', 'gallery')->name('gallery');
    Route::get('/profil', 'profile')->name('profile');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [LoginController::class, 'create'])->name('login');
        Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
    });

    Route::middleware(['auth', 'admin.active'])->group(function () {
        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');

        Route::get('/berita', [NewsController::class, 'index'])->name('news.index');
        Route::get('/berita/tambah', [NewsController::class, 'create'])->name('news.create');
        Route::post('/berita', [NewsController::class, 'store'])->name('news.store');
        Route::get('/berita/{news}', [NewsController::class, 'show'])->whereNumber('news')->name('news.show');
        Route::get('/berita/{news}/edit', [NewsController::class, 'edit'])->whereNumber('news')->name('news.edit');
        Route::put('/berita/{news}', [NewsController::class, 'update'])->whereNumber('news')->name('news.update');
        Route::delete('/berita/{news}', [NewsController::class, 'destroy'])->whereNumber('news')->name('news.destroy');
        Route::prefix('/artikel/kategori')->name('article-categories.')->controller(ArticleTaxonomyController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{record}/edit', 'edit')->whereNumber('record')->name('edit');
            Route::put('/{record}', 'update')->whereNumber('record')->name('update');
            Route::patch('/{record}/status', 'toggleStatus')->whereNumber('record')->name('status');
        });
        Route::prefix('/artikel/jenis')->name('article-types.')->controller(ArticleTaxonomyController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{record}/edit', 'edit')->whereNumber('record')->name('edit');
            Route::put('/{record}', 'update')->whereNumber('record')->name('update');
            Route::patch('/{record}/status', 'toggleStatus')->whereNumber('record')->name('status');
        });
        Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
        Route::get('/artikel/tambah', [ArticleController::class, 'create'])->name('articles.create');
        Route::post('/artikel', [ArticleController::class, 'store'])->name('articles.store');
        Route::get('/artikel/{article}/pratinjau', [ArticleController::class, 'preview'])->whereNumber('article')->name('articles.preview');
        Route::get('/artikel/{article}/edit', [ArticleController::class, 'edit'])->whereNumber('article')->name('articles.edit');
        Route::get('/artikel/{article}', [ArticleController::class, 'show'])->whereNumber('article')->name('articles.show');
        Route::put('/artikel/{article}', [ArticleController::class, 'update'])->whereNumber('article')->name('articles.update');
        Route::delete('/artikel/{article}', [ArticleController::class, 'destroy'])->whereNumber('article')->name('articles.destroy');

        // Manajemen Agenda
        Route::prefix('/agenda')
            ->name('events.')
            ->controller(EventController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/tambah', 'create')->name('create');
                Route::post('/', 'store')->name('store');

                Route::get('/{event}/edit', 'edit')
                    ->whereNumber('event')
                    ->name('edit');

                Route::get('/{event}', 'show')
                    ->whereNumber('event')
                    ->name('show');

                Route::put('/{event}', 'update')
                    ->whereNumber('event')
                    ->name('update');

                Route::delete('/{event}', 'destroy')
                    ->whereNumber('event')
                    ->name('destroy');
            });

        // Manajemen Galeri
        Route::prefix('/galeri')
            ->name('gallery.')
            ->controller(GalleryAlbumController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');

                Route::get('/tambah', 'create')->name('create');

                Route::post('/', 'store')->name('store');

                Route::get('/{album}/edit', 'edit')
                    ->whereNumber('album')
                    ->name('edit');

                Route::get('/{album}', 'show')
                    ->whereNumber('album')
                    ->name('show');

                Route::put('/{album}', 'update')
                    ->whereNumber('album')
                    ->name('update');

                Route::delete('/{album}/foto/{photo}', 'destroyPhoto')
                    ->whereNumber('album')
                    ->whereNumber('photo')
                    ->name('photos.destroy');

                Route::delete('/{album}', 'destroy')
                    ->whereNumber('album')
                    ->name('destroy');
            });

        
        // Manajemen Struktur Kepengurusan
        Route::prefix('/profil-organisasi')
            ->name('organization.')
            ->controller(OrganizationController::class)
            ->group(function () {
                Route::get('/', 'index')
                    ->middleware('can:viewAny,'.OrganizationalUnit::class)
                    ->name('profile');

                Route::get('/{unit}/periode', 'periods')
                    ->whereNumber('unit')
                    ->name('periods.index');

                Route::get('/{unit}/periode/tambah', 'createPeriod')
                    ->whereNumber('unit')
                    ->name('periods.create');

                Route::post('/{unit}/periode', 'storePeriod')
                    ->whereNumber('unit')
                    ->name('periods.store');

                Route::get('/{unit}/periode/{period}/edit', 'editPeriod')
                    ->whereNumber('unit')
                    ->whereNumber('period')
                    ->name('periods.edit');

                Route::put('/{unit}/periode/{period}', 'updatePeriod')
                    ->whereNumber('unit')
                    ->whereNumber('period')
                    ->name('periods.update');

                Route::patch('/{unit}/periode/{period}/aktifkan', 'activatePeriod')
                    ->whereNumber('unit')
                    ->whereNumber('period')
                    ->name('periods.activate');

                Route::get('/{unit}/periode/{period}/anggota', 'members')
                    ->whereNumber('unit')
                    ->whereNumber('period')
                    ->name('members.index');

                Route::post('/{unit}/periode/{period}/anggota', 'storeMember')
                    ->whereNumber('unit')
                    ->whereNumber('period')
                    ->name('members.store');

                Route::put('/{unit}/periode/{period}/anggota/{member}', 'updateMember')
                    ->whereNumber('unit')
                    ->whereNumber('period')
                    ->whereNumber('member')
                    ->name('members.update');

                Route::delete('/{unit}/periode/{period}/anggota/{member}', 'destroyMember')
                    ->whereNumber('unit')
                    ->whereNumber('period')
                    ->whereNumber('member')
                    ->name('members.destroy');
            });


        Route::get('/pengguna', [DashboardController::class, 'placeholder'])
            ->defaults('page', 'users')
            ->middleware('can:users.manage')
            ->name('users.index');

        // Manajemen Kategori Berita
        Route::prefix('/berita/kategori')
            ->name('news-categories.')
            ->controller(NewsCategoryController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/tambah', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{category}/edit', 'edit')
                    ->whereNumber('category')
                    ->name('edit');
                Route::put('/{category}', 'update')
                    ->whereNumber('category')
                    ->name('update');
                Route::patch('/{category}/status', 'toggleActive')
                    ->whereNumber('category')
                    ->name('active');
            });
    });
});
