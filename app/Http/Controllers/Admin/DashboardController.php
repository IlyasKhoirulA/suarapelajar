<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Enums\EventStatus;
use App\Enums\GalleryAlbumStatus;
use App\Enums\NewsStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\News;
use App\Models\OrganizationalUnit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PLACEHOLDERS = [
        'news' => [
            'title' => 'Berita',
            'description' => 'Ruang pengelolaan berita SUARA PELAJAR.',
            'notice' => 'Pengelolaan berita belum tersedia.',
        ],
        'articles' => [
            'title' => 'Artikel',
            'description' => 'Ruang pengelolaan artikel dan opini.',
            'notice' => 'Pengelolaan artikel belum tersedia.',
        ],
        'events' => [
            'title' => 'Agenda',
            'description' => 'Ruang pengelolaan agenda kegiatan.',
            'notice' => 'Pengelolaan agenda belum tersedia.',
        ],
        'gallery' => [
            'title' => 'Galeri',
            'description' => 'Ruang pengelolaan dokumentasi kegiatan.',
            'notice' => 'Pengelolaan galeri belum tersedia.',
        ],
        'organization' => [
            'title' => 'Profil Organisasi',
            'description' => 'Ruang pengelolaan profil dan informasi organisasi.',
            'notice' => 'Pengelolaan profil organisasi belum tersedia.',
        ],
        'users' => [
            'title' => 'Pengguna',
            'description' => 'Ruang pengelolaan akun administrator.',
            'notice' => 'Manajemen pengguna belum tersedia.',
        ],
    ];

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $identity = $this->identity($user);

        $canViewNews = Gate::allows('viewAny', News::class);
        $canViewArticles = Gate::allows('viewAny', Article::class);
        $canViewEvents = Gate::allows('viewAny', Event::class);
        $canViewGallery = Gate::allows('viewAny', GalleryAlbum::class);

        $newsQuery = News::query();
        $articleQuery = Article::query();
        $eventQuery = Event::query();
        $galleryQuery = GalleryAlbum::query();

        if ($canViewNews) {
            $newsQuery->visibleTo($user);
        } else {
            $newsQuery->whereRaw('1 = 0');
        }

        if ($canViewArticles) {
            $articleQuery->visibleTo($user);
        } else {
            $articleQuery->whereRaw('1 = 0');
        }

        if ($canViewEvents) {
            $eventQuery->visibleTo($user);
        } else {
            $eventQuery->whereRaw('1 = 0');
        }

        if ($canViewGallery) {
            $galleryQuery->visibleTo($user);
        } else {
            $galleryQuery->whereRaw('1 = 0');
        }

        $newsCounts = (clone $newsQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $articleCounts = (clone $articleQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $eventCounts = (clone $eventQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $galleryCounts = (clone $galleryQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $draftTotal =
            (int) ($newsCounts[NewsStatus::Draft->value] ?? 0)
            + (int) ($articleCounts[ArticleStatus::Draft->value] ?? 0)
            + (int) ($eventCounts[EventStatus::Draft->value] ?? 0)
            + (int) ($galleryCounts[GalleryAlbumStatus::Draft->value] ?? 0);

        $publishedTotal =
            (int) ($newsCounts[NewsStatus::Published->value] ?? 0)
            + (int) ($articleCounts[ArticleStatus::Published->value] ?? 0)
            + (int) ($eventCounts[EventStatus::Published->value] ?? 0)
            + (int) ($galleryCounts[GalleryAlbumStatus::Published->value] ?? 0);

        $archivedTotal =
            (int) ($newsCounts[NewsStatus::Archived->value] ?? 0)
            + (int) ($articleCounts[ArticleStatus::Archived->value] ?? 0)
            + (int) ($eventCounts[EventStatus::Archived->value] ?? 0)
            + (int) ($galleryCounts[GalleryAlbumStatus::Archived->value] ?? 0);

        $statistics = [
            [
                'label' => 'Total Berita',
                'value' => number_format((clone $newsQuery)->count(), 0, ',', '.'),
                'description' => 'Seluruh berita yang dikelola',
                'icon' => 'news',
            ],
            [
                'label' => 'Total Artikel',
                'value' => number_format((clone $articleQuery)->count(), 0, ',', '.'),
                'description' => 'Seluruh artikel yang dikelola',
                'icon' => 'articles',
            ],
            [
                'label' => 'Agenda Mendatang',
                'value' => number_format(
                    (clone $eventQuery)
                        ->published()
                        ->where('start_at', '>=', now())
                        ->count(),
                    0,
                    ',',
                    '.'
                ),
                'description' => 'Agenda terbit yang akan datang',
                'icon' => 'events',
            ],
            [
                'label' => 'Total Album Galeri',
                'value' => number_format((clone $galleryQuery)->count(), 0, ',', '.'),
                'description' => 'Album dokumentasi organisasi',
                'icon' => 'gallery',
            ],
        ];

        $latestItems = collect();

        $collectLatest = function ($query, string $type, string $routeName) {
            return $query
                ->latest('updated_at')
                ->limit(5)
                ->get(['id', 'title', 'status', 'updated_at'])
                ->map(function ($item) use ($type, $routeName) {
                    $status = $item->status->value;

                    return [
                        'title' => $item->title,
                        'type' => $type,
                        'status' => match ($status) {
                            'draft' => 'Draf',
                            'published' => 'Terbit',
                            'archived' => 'Diarsipkan',
                            default => ucfirst($status),
                        },
                        'status_tone' => match ($status) {
                            'draft' => 'amber',
                            'published' => 'green',
                            'archived' => 'slate',
                            default => 'slate',
                        },
                        'updated_at' => $item->updated_at,
                        'url' => route($routeName, $item->id),
                    ];
                });
        };

        if ($canViewNews) {
            $latestItems = $latestItems->concat(
                $collectLatest(
                    News::query()->visibleTo($user),
                    'Berita',
                    'admin.news.show'
                )
            );
        }

        if ($canViewArticles) {
            $latestItems = $latestItems->concat(
                $collectLatest(
                    Article::query()->visibleTo($user),
                    'Artikel',
                    'admin.articles.show'
                )
            );
        }

        if ($canViewEvents) {
            $latestItems = $latestItems->concat(
                $collectLatest(
                    Event::query()->visibleTo($user),
                    'Agenda',
                    'admin.events.show'
                )
            );
        }

        if ($canViewGallery) {
            $latestItems = $latestItems->concat(
                $collectLatest(
                    GalleryAlbum::query()->visibleTo($user),
                    'Album Galeri',
                    'admin.gallery.show'
                )
            );
        }

        $latestItems = $latestItems
            ->sortByDesc(fn ($item) => $item['updated_at'])
            ->take(8)
            ->values();

        return view('admin.dashboard', [
            'identity' => $identity,
            'pageTitle' => 'Dashboard',
            'statistics' => $statistics,
            'contentSummary' => [
                'draft' => $draftTotal,
                'published' => $publishedTotal,
                'archived' => $archivedTotal,
            ],
            'latestItems' => $latestItems,
        ]);
    }

    public function placeholder(Request $request): View
    {
        $page = $request->route('page');

        abort_unless(isset(self::PLACEHOLDERS[$page]), 404);

        return view('admin.placeholder', [
            'identity' => $this->identity($request->user()),
            'pageTitle' => self::PLACEHOLDERS[$page]['title'],
            'description' => self::PLACEHOLDERS[$page]['description'],
            'notice' => self::PLACEHOLDERS[$page]['notice'],
        ]);
    }

    /** @return array{name: string, initials: string, role: string, unit: string} */
    private function identity(User $user): array
    {
        $user->loadMissing(['roles.permissions', 'organizationalUnit']);

        $nameParts = collect(preg_split('/\s+/', trim($user->name)) ?: [])
            ->filter();

        $initials = $nameParts
            ->take(2)
            ->map(fn (string $part) => mb_substr($part, 0, 1))
            ->implode('');

        $role = $user->hasRole('super-admin')
            ? 'Super Admin'
            : ($user->hasRole('admin-pc') ? 'Admin PC' : 'Administrator');

        $unit = $user->canViewAllOrganizationalUnits()
            ? 'Cakupan global'
            : ($user->organizationalUnit?->name ?? 'Unit organisasi belum ditentukan');

        return [
            'name' => $user->name,
            'initials' => mb_strtoupper($initials),
            'role' => $role,
            'unit' => $unit,
        ];
    }
}
