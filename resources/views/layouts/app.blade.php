<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="SUARA PELAJAR adalah ruang informasi, inspirasi, dan aspirasi pelajar PC IPNU Kabupaten Bandung Barat.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="SUARA PELAJAR — Ruang Informasi Pelajar">
    <meta property="og:description" content="Ruang Informasi, Inspirasi, dan Aspirasi Pelajar.">
    <meta property="og:locale" content="id_ID">
    <title>@yield('title', 'SUARA PELAJAR — Ruang Informasi, Inspirasi, dan Aspirasi Pelajar')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3">Lewati ke konten utama</a>
@include('partials.header')
@yield('content')
@include('partials.footer')
</body>
</html>
