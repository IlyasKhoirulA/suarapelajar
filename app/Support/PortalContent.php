<?php

namespace App\Support;

class PortalContent
{
    public static function news(): array
    {
        return [
            ['slug' => 'kaderisasi-ruang-belajar-bersama', 'category' => 'Kaderisasi', 'date' => '2026-11-12', 'title' => 'Kaderisasi sebagai ruang belajar dan bertumbuh bersama', 'excerpt' => 'Ruang untuk mengasah kepemimpinan, memperluas wawasan, dan merawat semangat kebersamaan.', 'image' => 'photo-1523580494863-6f3031224c94', 'body' => 'Kaderisasi dapat menjadi ruang belajar yang mempertemukan gagasan, pengalaman, dan semangat untuk tumbuh bersama. Konten ini merupakan contoh dan perlu diganti dengan berita terverifikasi.'],
            ['slug' => 'akses-belajar-lebih-dekat', 'category' => 'Pendidikan', 'date' => '2026-11-08', 'title' => 'Membuka akses belajar yang lebih dekat dengan pelajar', 'excerpt' => 'Gagasan dan cerita seputar pendidikan yang berangkat dari pengalaman pelajar.', 'image' => 'photo-1509062522246-3755977927d7', 'body' => 'Pendidikan yang dekat dengan keseharian pelajar membuka kesempatan untuk belajar dari pengalaman sekitar. Konten ini merupakan contoh dan perlu diganti dengan berita terverifikasi.'],
            ['slug' => 'kolaborasi-untuk-lingkungan', 'category' => 'Kegiatan', 'date' => '2026-11-02', 'title' => 'Kolaborasi kecil, dampak baik untuk lingkungan sekitar', 'excerpt' => 'Inisiatif bersama dapat menjadi awal perubahan yang terasa di sekitar kita.', 'image' => 'photo-1511632765486-a01980e01a18', 'body' => 'Kolaborasi memberi ruang bagi pelajar untuk saling mendukung dan menghadirkan dampak baik di lingkungan. Konten ini merupakan contoh dan perlu diganti dengan berita terverifikasi.'],
            ['slug' => 'ruang-aspirasi-pelajar', 'category' => 'Pelajar', 'date' => '2026-10-28', 'title' => 'Merawat ruang aspirasi yang terbuka bagi pelajar', 'excerpt' => 'Ruang dialog membantu gagasan berkembang menjadi langkah bersama.', 'image' => 'photo-1529156069898-49953e39b3ac', 'body' => 'Aspirasi pelajar tumbuh ketika tersedia ruang dialog yang terbuka, saling menghargai, dan berorientasi pada kebaikan bersama. Konten ini merupakan contoh dan perlu diganti dengan berita terverifikasi.'],
            ['slug' => 'semangat-belajar-dan-berkarya', 'category' => 'Organisasi', 'date' => '2026-10-20', 'title' => 'Semangat belajar dan berkarya dari lingkungan terdekat', 'excerpt' => 'Hal sederhana di sekitar dapat menjadi awal dari karya yang bermakna.', 'image' => 'photo-1523240795612-9a054b0db644', 'body' => 'Proses belajar dan berkarya dapat dimulai dari hal yang dekat dengan kehidupan pelajar. Konten ini merupakan contoh dan perlu diganti dengan berita terverifikasi.'],
        ];
    }

    public static function articles(): array
    {
        return [
            ['slug' => 'berani-menyuarakan-gagasan', 'category' => 'Perspektif', 'date' => '2026-11-15', 'title' => 'Menjadi pelajar yang berani menyuarakan gagasan', 'excerpt' => 'Catatan tentang keberanian, kepedulian, dan ruang aman untuk bertukar pikiran.', 'image' => 'photo-1529156069898-49953e39b3ac', 'body' => 'Keberanian menyampaikan gagasan tumbuh bersama sikap saling mendengar. Ruang aman membantu pelajar menguji pikiran, menerima masukan, dan memperkaya cara pandang. Naskah ini adalah contoh editorial, bukan tulisan terbit.'],
            ['slug' => 'belajar-dari-sekitar', 'category' => 'Inspirasi', 'date' => '2026-11-05', 'title' => 'Belajar dari sekitar, bergerak untuk masa depan', 'excerpt' => 'Setiap pengalaman menyimpan pelajaran yang bisa dibagikan dan ditumbuhkan.', 'image' => 'photo-1523240795612-9a054b0db644', 'body' => 'Pengalaman sehari-hari dapat menjadi bahan belajar yang berarti ketika dibagikan dan direnungkan bersama. Naskah ini adalah contoh editorial, bukan tulisan terbit.'],
            ['slug' => 'berkolaborasi-dengan-empati', 'category' => 'Organisasi', 'date' => '2026-10-25', 'title' => 'Berkolaborasi dengan empati dan tujuan bersama', 'excerpt' => 'Kolaborasi yang baik dimulai dari kemauan memahami pengalaman satu sama lain.', 'image' => 'photo-1511632765486-a01980e01a18', 'body' => 'Empati membuat kerja bersama lebih terbuka terhadap pengalaman dan kebutuhan yang beragam. Naskah ini adalah contoh editorial, bukan tulisan terbit.'],
            ['slug' => 'merawat-semangat-literasi', 'category' => 'Pendidikan', 'date' => '2026-10-10', 'title' => 'Merawat semangat literasi di tengah perubahan', 'excerpt' => 'Kebiasaan membaca dan bertanya memperluas cara kita memahami dunia.', 'image' => 'photo-1509062522246-3755977927d7', 'body' => 'Literasi berkembang melalui kebiasaan membaca, berdiskusi, dan memeriksa informasi dengan cermat. Naskah ini adalah contoh editorial, bukan tulisan terbit.'],
        ];
    }

    public static function events(): array
    {
        return [
            ['slug' => 'contoh-ruang-belajar-pelajar', 'date' => '2027-02-14', 'title' => 'Contoh agenda: Ruang belajar pelajar', 'location' => 'Lokasi akan dikonfirmasi', 'status' => 'Contoh agenda', 'excerpt' => 'Tanggal dan kegiatan ini hanya contoh untuk pratinjau tampilan, bukan jadwal resmi.', 'image' => 'photo-1529390079861-591de354faf5'],
            ['slug' => 'contoh-temu-kader', 'date' => '2027-03-07', 'title' => 'Contoh agenda: Temu dan berbagi kader', 'location' => 'Lokasi akan dikonfirmasi', 'status' => 'Contoh agenda', 'excerpt' => 'Informasi ini belum merupakan pengumuman kegiatan resmi.', 'image' => 'photo-1523580494863-6f3031224c94'],
            ['slug' => 'contoh-kegiatan-sosial', 'date' => '2027-04-18', 'title' => 'Contoh agenda: Aksi sosial pelajar', 'location' => 'Lokasi akan dikonfirmasi', 'status' => 'Contoh agenda', 'excerpt' => 'Contoh isi agenda; tanggal, lokasi, dan detail masih placeholder.', 'image' => 'photo-1511632765486-a01980e01a18'],
        ];
    }

    public static function gallery(): array
    {
        return [
            ['title' => 'Kebersamaan pelajar', 'caption' => 'Placeholder dokumentasi — ganti dengan foto organisasi yang terverifikasi.', 'image' => 'photo-1511632765486-a01980e01a18'],
            ['title' => 'Ruang belajar bersama', 'caption' => 'Ilustrasi kegiatan belajar, bukan dokumentasi resmi.', 'image' => 'photo-1509062522246-3755977927d7'],
            ['title' => 'Semangat berkarya', 'caption' => 'Placeholder dokumentasi — ganti dengan aset resmi.', 'image' => 'photo-1523240795612-9a054b0db644'],
            ['title' => 'Berbagi gagasan', 'caption' => 'Ilustrasi pelajar berdiskusi, bukan dokumentasi resmi.', 'image' => 'photo-1529156069898-49953e39b3ac'],
            ['title' => 'Belajar dan bertumbuh', 'caption' => 'Placeholder dokumentasi organisasi.', 'image' => 'photo-1523580494863-6f3031224c94'],
            ['title' => 'Kolaborasi pelajar', 'caption' => 'Ilustrasi kebersamaan, bukan dokumentasi resmi.', 'image' => 'photo-1529390079861-591de354faf5'],
        ];
    }
}
