@extends('layouts.app')

@section('title', $event['title'] . ' — SUARA PELAJAR')

@section('content')
<main id="main-content" class="mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">
    <nav aria-label="Breadcrumb" class="mb-8 text-xs font-medium text-slate-500"><a href="{{ route('home') }}" class="hover:text-leaf">Beranda</a><span class="mx-2 text-slate-300">/</span><a href="{{ route('events.index') }}" class="hover:text-leaf">Agenda</a><span class="mx-2 text-slate-300">/</span><span class="text-forest">Detail</span></nav>
    <article class="mx-auto max-w-4xl"><span class="rounded-full bg-[#fcf3dc] px-3 py-1.5 text-[10px] font-bold text-[#70591e]">{{ $event['status'] }}</span><h1 class="mt-4 font-display text-3xl font-extrabold leading-tight tracking-[-.045em] text-forest sm:text-5xl">{{ $event['title'] }}</h1><div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-500"><time datetime="{{ $event['date'] }}">Contoh tanggal · {{ date('d/m/Y', strtotime($event['date'])) }}</time><span>{{ $event['location'] }}</span></div><img src="https://images.unsplash.com/{{ $event['image'] }}?auto=format&fit=crop&w=1500&q=85" alt="Ilustrasi agenda kegiatan pelajar" class="mt-8 aspect-[1.9] w-full rounded-2xl object-cover" fetchpriority="high"><p class="mt-7 rounded-lg border border-[#ead9aa] bg-[#fcf8ed] px-4 py-3 text-sm leading-6 text-[#65552f]">Agenda ini hanya contoh untuk pratinjau. Tanggal, lokasi, dan kegiatan bukan informasi resmi.</p><p class="mt-5 text-base leading-8 text-slate-700">{{ $event['excerpt'] }}</p><a href="{{ route('events.index') }}" class="mt-8 inline-flex items-center gap-2 text-sm font-bold text-leaf hover:text-forest"><span aria-hidden="true">←</span> Kembali ke agenda</a></article>
</main>
@endsection
