<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\News;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $publishedNews = News::query()
            ->published()
            ->with('category')
            ->orderByDesc('published_at');

        // Berita utama untuk Hero.
        $featured = (clone $publishedNews)->first();

        // Dua berita pendamping.
        $sideNews = (clone $publishedNews)
            ->when(
                $featured,
                fn ($query) => $query->where('id', '!=', $featured->id)
            )
            ->take(2)
            ->get();

        // Tiga berita berikutnya.
        $news = (clone $publishedNews)
            ->when(
                $featured,
                fn ($query) => $query->where('id', '!=', $featured->id)
            )
            ->whereNotIn('id', $sideNews->pluck('id'))
            ->take(3)
            ->get();

        // Artikel terbaru yang sudah dipublikasikan.
        $articles = Article::query()
            ->published()
            ->with('articleCategory')
            ->orderByDesc('published_at')
            ->take(2)
            ->get();

        // Agenda yang sudah dipublikasikan.
        $events = Schema::hasTable('events')
            ? Event::query()
                ->published()
                ->orderBy('start_at')
                ->limit(3)
                ->get()
            : collect();

        // Foto terbaru dari album galeri yang sudah dipublikasikan.
        $galleryPhotos = GalleryAlbum::query()
            ->published()
            ->with('photos')
            ->get()
            ->flatMap(fn ($album) => $album->photos)
            ->filter(
                fn ($photo) => Storage::disk('public')
                    ->exists($photo->image_path)
            )
            ->sortByDesc('id')
            ->take(4)
            ->values();

        return view('home', compact(
            'featured',
            'sideNews',
            'news',
            'articles',
            'events',
            'galleryPhotos'
        ));
    }
}
