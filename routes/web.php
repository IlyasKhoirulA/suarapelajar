<?php

use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PortalController;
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

        Route::get('/berita', [DashboardController::class, 'placeholder'])
            ->defaults('page', 'news')
            ->middleware('can:content.view')
            ->name('news.index');
        Route::get('/artikel', [DashboardController::class, 'placeholder'])
            ->defaults('page', 'articles')
            ->middleware('can:content.view')
            ->name('articles.index');
        Route::get('/agenda', [DashboardController::class, 'placeholder'])
            ->defaults('page', 'events')
            ->middleware('can:content.view')
            ->name('events.index');
        Route::get('/galeri', [DashboardController::class, 'placeholder'])
            ->defaults('page', 'gallery')
            ->middleware('can:content.view')
            ->name('gallery.index');
        Route::get('/profil-organisasi', [DashboardController::class, 'placeholder'])
            ->defaults('page', 'organization')
            ->middleware('can:viewAny,'.OrganizationalUnit::class)
            ->name('organization.profile');
        Route::get('/pengguna', [DashboardController::class, 'placeholder'])
            ->defaults('page', 'users')
            ->middleware('can:users.manage')
            ->name('users.index');
    });
});
