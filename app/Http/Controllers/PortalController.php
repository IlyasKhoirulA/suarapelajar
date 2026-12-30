<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\News;
use App\Support\NewsContentSanitizer;
use App\Support\PortalContent;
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
     * Menampilkan daftar agenda.
     */
    public function events(): View
    {
        return view('portal.events', [
            'events' => PortalContent::events(),
        ]);
    }

    /**
     * Menampilkan detail agenda.
     */
    public function eventDetail(string $slug): View
    {
        $event = collect(PortalContent::events())
            ->firstWhere('slug', $slug);

        abort_unless($event, 404);

        return view('portal.event-detail', compact('event'));
    }

    /**
     * Menampilkan galeri.
     */
    public function gallery(): View
    {
        return view('portal.gallery', [
            'photos' => PortalContent::gallery(),
        ]);
    }

    /**
     * Menampilkan profil organisasi.
     */
    public function profile(): View
    {
        return view('portal.profile');
    }
}
