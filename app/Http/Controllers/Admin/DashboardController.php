<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PLACEHOLDERS = [
        'news' => [
            'title' => 'Berita',
            'description' => 'Ruang pengelolaan berita SUARA PELAJAR.',
            'notice' => 'Pengelolaan berita belum tersedia. Konten contoh pada website publik tidak ditampilkan sebagai data dashboard.',
        ],
        'articles' => [
            'title' => 'Artikel',
            'description' => 'Ruang pengelolaan artikel dan opini.',
            'notice' => 'Pengelolaan artikel belum tersedia. Belum ada data artikel yang dikelola melalui dashboard.',
        ],
        'events' => [
            'title' => 'Agenda',
            'description' => 'Ruang pengelolaan agenda kegiatan.',
            'notice' => 'Pengelolaan agenda belum tersedia. Data contoh publik tidak dihitung sebagai agenda resmi.',
        ],
        'gallery' => [
            'title' => 'Galeri',
            'description' => 'Ruang pengelolaan dokumentasi kegiatan.',
            'notice' => 'Pengelolaan galeri belum tersedia. Belum ada data galeri yang dikelola melalui dashboard.',
        ],
        'organization' => [
            'title' => 'Profil Organisasi',
            'description' => 'Ruang pengelolaan profil dan informasi organisasi.',
            'notice' => 'Pengelolaan profil organisasi belum tersedia.',
        ],
        'users' => [
            'title' => 'Pengguna',
            'description' => 'Ruang pengelolaan akun administrator.',
            'notice' => 'Manajemen pengguna belum tersedia. Tidak ada akun yang dapat dikelola dari halaman ini.',
        ],
    ];

    public function __invoke(Request $request): View
    {
        $identity = $this->identity($request->user());

        return view('admin.dashboard', [
            'identity' => $identity,
            'pageTitle' => 'Dashboard',
            'statistics' => [
                ['label' => 'Total Berita', 'value' => '—', 'description' => 'Data belum tersedia', 'icon' => 'news'],
                ['label' => 'Total Artikel', 'value' => '—', 'description' => 'Data belum tersedia', 'icon' => 'articles'],
                ['label' => 'Agenda Mendatang', 'value' => '—', 'description' => 'Data belum tersedia', 'icon' => 'events'],
                ['label' => 'Total Galeri', 'value' => '—', 'description' => 'Data belum tersedia', 'icon' => 'gallery'],
            ],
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

        $nameParts = collect(preg_split('/\s+/', trim($user->name)) ?: [])->filter();
        $initials = $nameParts->take(2)->map(fn (string $part) => mb_substr($part, 0, 1))->implode('');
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
