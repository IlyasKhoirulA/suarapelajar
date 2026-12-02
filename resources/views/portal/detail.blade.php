@extends('layouts.app')

@section('title', $item['title'] . ' — SUARA PELAJAR')

@section('content')
<main id="main-content" class="mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">
    <nav aria-label="Breadcrumb" class="mb-8 text-xs font-medium text-slate-500"><a href="{{ route('home') }}" class="hover:text-leaf">Beranda</a><span class="mx-2 text-slate-300">/</span><a href="{{ route($type . '.index') }}" class="hover:text-leaf">{{ $section }}</a><span class="mx-2 text-slate-300">/</span><span class="text-forest">Detail</span></nav>
    <article>
        <div class="mx-auto max-w-3xl text-center"><span class="eyebrow">{{ $item['category'] }}</span><h1 class="mt-3 font-display text-3xl font-extrabold leading-tight tracking-[-.045em] text-forest sm:text-5xl">{{ $item['title'] }}</h1><time class="mt-4 block text-sm text-slate-500" datetime="{{ $item['date'] }}">Konten contoh · {{ date('d/m/Y', strtotime($item['date'])) }}</time><p class="mx-auto mt-5 max-w-2xl text-base leading-7 text-slate-600">{{ $item['excerpt'] }}</p></div>
        <img src="https://images.unsplash.com/{{ $item['image'] }}?auto=format&fit=crop&w=1500&q=85" alt="Ilustrasi {{ strtolower($item['category']) }}" class="mt-9 aspect-[1.9] w-full rounded-2xl object-cover" fetchpriority="high">
        <div class="mx-auto mt-8 max-w-3xl"><p class="mb-5 rounded-lg border border-[#ead9aa] bg-[#fcf8ed] px-4 py-3 text-xs leading-5 text-[#65552f]">Halaman ini memakai data contoh untuk pratinjau. Ganti dengan konten dan tanggal yang telah diverifikasi sebelum dipublikasikan.</p><p class="text-base leading-8 text-slate-700">{{ $item['body'] }}</p><a href="{{ route($type . '.index') }}" class="mt-8 inline-flex items-center gap-2 text-sm font-bold text-leaf hover:text-forest"><span aria-hidden="true">←</span> Kembali ke {{ strtolower($section) }}</a></div>
    </article>
</main>
@endsection
