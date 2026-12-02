<?php

namespace App\Http\Controllers;

use App\Support\PortalContent;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $news = PortalContent::news();
        $articles = PortalContent::articles();

        return view('home', [
            'featured' => [
                'category' => 'Organisasi',
                'date' => 'Sorotan redaksi',
                'title' => 'Ruang tumbuh bagi pelajar yang ingin bergerak dan memberi arti',
                'excerpt' => 'SUARA PELAJAR hadir sebagai ruang informasi, inspirasi, dan aspirasi pelajar di Kabupaten Bandung Barat.',
                'image' => 'photo-1529390079861-591de354faf5',
            ],
            'news' => $news,
            'articles' => $articles,
            'events' => [
                ['day' => '00', 'month' => 'CONTOH', 'slug' => 'contoh-ruang-belajar-pelajar', 'title' => 'Contoh agenda: Ruang belajar pelajar', 'place' => 'Lokasi akan dikonfirmasi', 'excerpt' => 'Tanggal dan kegiatan ini hanya contoh untuk pratinjau, bukan jadwal resmi.'],
                ['day' => '00', 'month' => 'CONTOH', 'slug' => 'contoh-temu-kader', 'title' => 'Contoh agenda: Temu dan berbagi kader', 'place' => 'Lokasi akan dikonfirmasi', 'excerpt' => 'Informasi ini belum merupakan pengumuman kegiatan resmi.'],
                ['day' => '00', 'month' => 'CONTOH', 'slug' => 'contoh-kegiatan-sosial', 'title' => 'Contoh agenda: Aksi sosial pelajar', 'place' => 'Lokasi akan dikonfirmasi', 'excerpt' => 'Contoh isi agenda; detail masih placeholder.'],
            ],
        ]);
    }
}
