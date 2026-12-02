<?php

namespace App\Http\Controllers;

use App\Support\PortalContent;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PortalController extends Controller
{
    public function news(): View
    {
        return $this->listing('news', 'Berita', 'Kabar, cerita, dan informasi seputar pelajar dan organisasi.', PortalContent::news());
    }

    public function articleIndex(): View
    {
        return $this->listing('articles', 'Artikel', 'Gagasan dan perspektif pelajar untuk dibaca dan dibagikan.', PortalContent::articles());
    }

    public function newsDetail(string $slug): View
    {
        return $this->detail('news', $slug, PortalContent::news(), 'Berita');
    }

    public function articleDetail(string $slug): View
    {
        return $this->detail('articles', $slug, PortalContent::articles(), 'Artikel');
    }

    public function events(): View
    {
        return view('portal.events', ['events' => PortalContent::events()]);
    }

    public function eventDetail(string $slug): View
    {
        $event = collect(PortalContent::events())->firstWhere('slug', $slug);
        abort_unless($event, 404);

        return view('portal.event-detail', compact('event'));
    }

    public function gallery(): View
    {
        return view('portal.gallery', ['photos' => PortalContent::gallery()]);
    }

    public function profile(): View
    {
        return view('portal.profile');
    }

    private function listing(string $type, string $title, string $description, array $items): View
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 3;
        $collection = new Collection($items);
        $paginator = new LengthAwarePaginator(
            $collection->slice(($page - 1) * $perPage, $perPage)->values(),
            $collection->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => request()->query()]
        );

        return view('portal.listing', compact('type', 'title', 'description', 'paginator'));
    }

    private function detail(string $type, string $slug, array $items, string $section): View
    {
        $item = collect($items)->firstWhere('slug', $slug);
        abort_unless($item, 404);

        return view('portal.detail', compact('type', 'item', 'section'));
    }
}
