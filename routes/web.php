<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PortalController;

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
