<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\News;
use App\Support\NewsContentSanitizer;
use App\Support\PortalContent;
use App\Models\OrganizationalUnit;
use App\Models\Event;
use App\Models\GalleryAlbum;
use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\View\View;

class PortalController extends Controller
{
    /**
     * Menampilkan daftar berita yang sudah dipublikasikan.
     */
    public function news(): View
    {
        $paginator = News::query()
            ->published()
            ->with('category')
            ->orderByDesc('published_at')
            ->paginate(3);

        return view('portal.listing', [
            'type' => 'news',
            'title' => 'Berita',
            'description' => 'Kabar, cerita, dan informasi seputar pelajar dan organisasi.',
            'paginator' => $paginator,
        ]);
    }

    /**
     * Menampilkan daftar artikel yang sudah dipublikasikan.
     */
    public function articleIndex(): View
    {
        $paginator = Article::query()
            ->published()
            ->with(['articleCategory', 'articleType'])
            ->orderByDesc('published_at')
            ->paginate(3);

        return view('portal.listing', [
            'type' => 'articles',
            'title' => 'Artikel',
            'description' => 'Gagasan dan perspektif pelajar untuk dibaca dan dibagikan.',
            'paginator' => $paginator,
        ]);
    }

    /**
     * Menampilkan detail berita.
     */
    public function newsDetail(
        string $slug,
        NewsContentSanitizer $sanitizer
    ): View {
        $item = News::query()
            ->published()
            ->with('category')
            ->where('slug', $slug)
            ->firstOrFail();

        $section = 'Berita';

        $contentHtml = $sanitizer->sanitize(
            (string) $item->content
        );

        return view('portal.detail', [
            'type' => 'news',
            'item' => $item,
            'section' => $section,
            'contentHtml' => $contentHtml,
        ]);
    }

    /**
     * Menampilkan detail artikel.
     */
    public function articleDetail(
        string $slug,
        NewsContentSanitizer $sanitizer
    ): View {
        $item = Article::query()
            ->published()
            ->with(['articleCategory', 'articleType'])
            ->where('slug', $slug)
            ->firstOrFail();

        $section = 'Artikel';

        $contentHtml = $sanitizer->sanitize(
            (string) $item->content
        );

        return view('portal.detail', [
            'type' => 'articles',
            'item' => $item,
            'section' => $section,
            'contentHtml' => $contentHtml,
        ]);
    }

    /**
     * Menampilkan daftar agenda yang sudah dipublikasikan.
     */
    public function events(): View
    {
        $events = \Illuminate\Support\Facades\Schema::hasTable('events')
            ? Event::query()
                ->published()
                ->orderBy('start_at')
                ->paginate(6)
            : new \Illuminate\Pagination\LengthAwarePaginator(
                collect(),
                0,
                6,
                1,
                [
                    'path' => request()->url(),
                    'query' => request()->query(),
                ]
            );

        return view('portal.events', compact('events'));
    }

    /**
     * Menampilkan detail agenda.
     */
    public function eventDetail(
        string $slug,
        NewsContentSanitizer $sanitizer
    ): View {
        $event = Event::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $contentHtml = $sanitizer->sanitize(
            (string) $event->content
        );

        return view('portal.event-detail', compact(
            'event',
            'contentHtml'
        ));
    }

    /**
     * Menampilkan galeri kegiatan yang sudah dipublikasikan.
     */
    public function gallery(): View
    {
        $albums = GalleryAlbum::query()
            ->published()
            ->whereHas('photos')
            ->with([
                'photos' => function ($query) {
                    $query
                        ->orderBy('sort_order')
                        ->orderBy('id');
                },
            ])
            ->orderByDesc('published_at')
            ->get();

        return view('portal.gallery', compact('albums'));
    }

    
    /**
     * Menampilkan profil organisasi.
     */
    public function profile(): View
    {
        $unit = OrganizationalUnit::query()
            ->where('type', 'pc')
            ->where('slug', 'pc-ipnu-kbb')
            ->where('is_active', true)
            ->with([
                'activeOrganizationPeriod' => function ($query) {
                    $query->with([
                        'activeMembers' => function ($members) {
                            $members
                                ->orderBy('sort_order')
                                ->orderBy('name');
                        },
                    ]);
                },
            ])
            ->first();

        $period = $unit?->activeOrganizationPeriod->first();

        $members = $period?->activeMembers ?? collect();

        return view('portal.profile', compact(
            'unit',
            'period',
            'members'
        ));
    }

}
