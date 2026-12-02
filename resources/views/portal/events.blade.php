@extends('layouts.app')

@section('title', 'Agenda — SUARA PELAJAR')

@section('content')
<main id="main-content">
    <section class="border-b border-[#e8eee8] bg-[#f5f7f4]"><div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16"><nav aria-label="Breadcrumb" class="mb-5 text-xs font-medium text-slate-500"><a href="{{ route('home') }}" class="hover:text-leaf">Beranda</a><span class="mx-2 text-slate-300">/</span><span class="text-forest">Agenda</span></nav><p class="eyebrow">Catat tanggalnya</p><h1 class="section-title mt-2 text-forest">Agenda kegiatan</h1><p class="mt-3 max-w-2xl text-sm leading-7 text-slate-600">Informasi kegiatan dan ruang temu pelajar. Agenda di bawah merupakan contoh tampilan, bukan jadwal resmi.</p></div></section>
    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16"><div class="grid gap-5 md:grid-cols-2">
        @foreach ($events as $event)
            <article class="overflow-hidden rounded-2xl border border-[#e9eee9] bg-white transition hover:shadow-lg hover:shadow-forest/5"><img src="https://images.unsplash.com/{{ $event['image'] }}?auto=format&fit=crop&w=900&q=80" alt="Ilustrasi {{ strtolower($event['title']) }}" class="aspect-[2.2] w-full object-cover" loading="lazy"><div class="p-5 sm:p-6"><div class="flex flex-wrap items-center justify-between gap-3"><span class="rounded-full bg-[#fcf3dc] px-3 py-1 text-[10px] font-bold text-[#70591e]">{{ $event['status'] }}</span><time class="text-xs font-semibold text-leaf" datetime="{{ $event['date'] }}">Contoh · {{ date('d/m/Y', strtotime($event['date'])) }}</time></div><h2 class="mt-4 font-display text-xl font-bold text-forest"><a href="{{ route('events.show', $event['slug']) }}" class="hover:text-leaf">{{ $event['title'] }}</a></h2><p class="mt-2 text-sm font-semibold text-slate-500">{{ $event['location'] }}</p><p class="mt-3 text-sm leading-6 text-slate-600">{{ $event['excerpt'] }}</p><a href="{{ route('events.show', $event['slug']) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-leaf">Detail agenda <span aria-hidden="true">→</span></a></div></article>
        @endforeach
    </div></section>
</main>
@endsection
