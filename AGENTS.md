# Panduan Pengembangan SUARA PELAJAR

## Gambaran proyek

- Aplikasi portal berita dan organisasi PC IPNU Kabupaten Bandung Barat.
- Domain produk: `suarapelajar.online`.
- Backend: Laravel 13, PHP 8.4+, MySQL 8.4.
- Tampilan: Laravel Blade, Tailwind CSS 4, JavaScript, dan Vite.
- Bahasa antarmuka dan konten: Bahasa Indonesia.
- Identitas visual: hijau IPNU sebagai warna utama, putih sebagai dasar, dan emas sebagai aksen.

## Struktur saat ini

- `app/`: model, controller, dan provider aplikasi.
- `bootstrap/`: bootstrap aplikasi dan pendaftaran provider.
- `config/`: konfigurasi Laravel, termasuk koneksi basis data.
- `database/migrations/`, `factories/`, `seeders/`: skema dan data uji.
- `resources/views/`: tampilan Blade.
- `resources/css/`, `resources/js/`: aset frontend yang diproses Vite.
- `routes/web.php`, `routes/console.php`: rute web dan perintah console.
- `tests/`: pengujian unit dan fitur.
- `public/`: berkas publik dan front controller.

Saat panduan ini dibuat, proyek masih berupa kerangka Laravel. Rute `/` menampilkan view bawaan, aset dasar Tailwind/Vite sudah disiapkan, dan model `User` masih bawaan. Migrasi awal mendefinisikan pengguna, reset kata sandi, sesi, cache, dan antrean. Jangan menganggap skema telah diterapkan ke basis data.

## Aturan perubahan

1. Pertahankan pola Laravel dan lakukan perubahan sekecil mungkin sesuai kebutuhan fitur.
2. Ikuti PSR-12, gunakan nama class/metode/variabel yang jelas, dan manfaatkan Laravel Pint bila tersedia.
3. Tempatkan HTTP controller di `app/Http/Controllers`, model Eloquent di `app/Models`, validasi input pada Form Request jika aturan mulai kompleks, dan otorisasi pada policy/gate atau middleware.
4. Untuk domain konten, struktur organisasi, agenda, galeri, dan kaderisasi, pisahkan tanggung jawab ke model, layanan bila logika bisnis memang perlu dipakai ulang, controller tipis, serta view Blade yang komponennya dapat digunakan kembali. Hindari membuat lapisan abstraksi tanpa kebutuhan.
5. Gunakan route bernama, route model binding, Eloquent, dan query yang terparameterisasi. Hindari query mentah kecuali ada alasan dan tetap gunakan binding.
6. View hanya menangani presentasi. Escape keluaran dengan Blade `{{ }}`; untuk konten HTML kaya, sanitasi melalui solusi yang disetujui sebelum dirender.
7. Buat migrasi baru untuk perubahan skema. Jangan mengubah konfigurasi koneksi atau menjalankan migrasi/seeder terhadap basis data tanpa instruksi yang jelas.
8. Jangan menghapus atau menimpa data/berkas proyek tanpa instruksi eksplisit. Periksa perubahan lokal sebelum mengedit berkas yang sudah ada.
9. Jangan menambahkan package tanpa kebutuhan dan persetujuan ruang lingkup. Periksa dependensi yang tersedia terlebih dahulu.
10. Saat implementasi, jelaskan perubahan dengan Bahasa Indonesia yang ringkas dan mudah dipahami.

## Arsitektur dan pengalaman produk

- Gunakan Laravel Blade sebagai fondasi halaman publik dan panel administrator; manfaatkan layout, partial, dan komponen Blade untuk elemen berulang.
- Kelompokkan route publik dan route administrator secara jelas. Lindungi area administrator dengan autentikasi, otorisasi per peran/izin, dan middleware yang sesuai.
- Pisahkan konten publik (berita, artikel/opini, agenda, galeri) dari pengelolaan internal. Simpan status publikasi dan metadata yang dibutuhkan untuk alur editorial.
- Rancang data wilayah/organisasi dengan relasi yang konsisten untuk PC, PAC, dan PK; hindari duplikasi data kepengurusan.
- Pastikan halaman responsif, dapat diakses dengan keyboard, memiliki label form yang jelas, kontras teks yang cukup, dan status validasi yang mudah dimengerti.
- Gunakan Bahasa Indonesia pada label, pesan validasi, navigasi, serta tanggal yang ditampilkan kepada pengunjung.

## Identitas desain

- Gunakan palet hijau, putih, dan aksen emas secara konsisten; jaga kontras dan keterbacaan.
- Terapkan tampilan modern, profesional, rapi, dan sesuai karakter organisasi pelajar.
- Simpan token warna, tipografi, jarak, dan komponen umum secara terpusat di CSS/Tailwind bila sistem desain mulai berkembang.
- Hindari ornamen berlebihan. Prioritaskan hierarki informasi, keterbacaan berita, dan navigasi yang mudah dipahami pada ponsel maupun desktop.
- Gunakan aset/logo resmi yang disediakan proyek atau organisasi; jangan membuat klaim identitas visual resmi dari aset sementara.

## Keamanan dan privasi

- Perlakukan `.env`, kredensial, token, kunci aplikasi, data anggota, dan informasi pribadi sebagai rahasia. Jangan pernah menyalinnya ke log, dokumentasi, jawaban, atau commit.
- Jangan membuka atau menampilkan nilai rahasia `.env`. Dokumentasikan nama variabel dan contoh placeholder di `.env.example` jika memang diperlukan.
- Validasi seluruh input dari pengguna. Terapkan CSRF untuk form web, otorisasi pada setiap tindakan administrator, dan pembatasan unggahan berdasarkan tipe serta ukuran.
- Hash kata sandi melalui mekanisme Laravel; jangan menyimpan kata sandi atau token mentah. Jangan mengekspos atribut sensitif dalam serialisasi model/API.
- Batasi akses dan pengumpulan data pribadi kader sesuai kebutuhan. Hindari mempublikasikan informasi pribadi tanpa dasar dan persetujuan yang sesuai.
- Escape output, batasi akses file unggahan, dan jangan mempercayai nama file maupun MIME type dari browser.
- Jangan mengubah koneksi basis data, menjalankan migrasi, atau menjalankan seeder pada lingkungan bersama/produksi tanpa instruksi yang sesuai.

## Persiapan lingkungan yang diketahui

- `composer.json` meminta Laravel `^13.0` dan PHP `^8.3`; dependensi Laravel yang terpasang adalah `13.45.0` dan platform lock/dependensi membutuhkan PHP minimal `8.4.1`.
- PHP CLI yang terdeteksi saat pemeriksaan adalah `8.2.12`, sehingga belum memenuhi syarat dan Artisan gagal sebelum aplikasi berjalan. Gunakan PHP CLI 8.4.x sebelum menjalankan perintah Laravel.
- Konfigurasi aktif memilih driver MySQL pada host lokal port `3307`; nama basis data terset sebagai `db_suarapelajar`. Nilai username/password sengaja tidak dicatat di panduan ini.
- `package.json` mendeklarasikan Tailwind CSS 4, Vite, plugin Laravel Vite, Axios, dan Concurrently. Direktori `node_modules` belum tersedia; Node.js terdeteksi, tetapi perintah `npm` PowerShell terhalang kebijakan eksekusi skrip pada mesin pemeriksaan.
- Sebelum fitur dimulai, selaraskan versi PHP CLI dengan dependensi, pastikan Node/npm dapat dijalankan, konfirmasi akses dan versi server MySQL tanpa mengubah `.env`, lalu tetapkan kebutuhan model/relasi, alur editorial, peran administrator, dan aturan publikasi.

## Verifikasi perubahan

- Tambahkan atau perbarui pengujian fitur/unit untuk perilaku baru bila lingkup kerja meminta implementasi dan verifikasi.
- Jalankan pemeriksaan yang relevan setelah lingkungan memenuhi syarat; jangan menjalankan migrasi terhadap basis data bersama hanya untuk verifikasi.
- Tinjau `git diff` untuk memastikan perubahan hanya mencakup lingkup pekerjaan dan tidak menyertakan rahasia.
