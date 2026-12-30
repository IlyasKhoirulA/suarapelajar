@extends('layouts.app')

@section('title', 'Agenda — SUARA PELAJAR')

@section('content')
<main id="main-content">

    {{-- Header halaman --}}
    <section class="border-b border-[#e8eee8] bg-[#f5f7f4]">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">

            <nav aria-label="Breadcrumb" class="mb-5 text-xs font-medium text-slate-500">
                <a href="{{ route('home') }}" class="hover:text-leaf">
                    Beranda
                </a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-forest">Agenda</span>
            </nav>

            <p class="eyebrow">Catat tanggalnya</p>

            <h1 class="section-title mt-2 text-forest">
                Agenda kegiatan
            </h1>

            <p class="mt-3 max-w-2xl text-sm leading-7 text-slate-600">
                Informasi kegiatan dan ruang temu pelajar.
            </p>

        </div>
    </section>

    {{-- Daftar agenda --}}
    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">

        @forelse ($events as $event)

            @if ($loop->first)
                <div class="grid gap-5 md:grid-cols-2">
            @endif

                    <article class="overflow-hidden rounded-2xl border border-[#e9eee9] bg-white transition hover:shadow-lg hover:shadow-forest/5">

                        {{-- Gambar agenda --}}
                        @if ($event->featured_image_path)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->featured_image_path) }}"
                                alt="{{ $event->title }}"
                                class="aspect-[2.2] w-full object-cover"
                                loading="lazy"
                            >
                        @else
                            <div class="flex aspect-[2.2] w-full items-center justify-center bg-[#f0f4ef]">
                                <span class="text-sm font-semibold text-slate-400">
                                    SUARA PELAJAR
                                </span>
                            </div>
                        @endif

                        <div class="p-5 sm:p-6">

                            <div class="flex flex-wrap items-center justify-between gap-3">

                                <span class="rounded-full bg-[#fcf3dc] px-3 py-1 text-[10px] font-bold text-[#70591e]">
                                    Agenda
                                </span>

                                <time
                                    class="text-xs font-semibold text-leaf"
                                    datetime="{{ $event->start_at->toIso8601String() }}"
                                >
                                    {{ $event->start_at->translatedFormat('d F Y') }}
                                </time>

                            </div>

                            {{-- Judul --}}
                            <h2 class="mt-4 font-display text-xl font-bold text-forest">
                                <a
                                    href="{{ route('events.show', $event->slug) }}"
                                    class="hover:text-leaf"
                                >
                                    {{ $event->title }}
                                </a>
                            </h2>

                            {{-- Lokasi --}}
                            @if ($event->location)
                                <p class="mt-2 text-sm font-semibold text-slate-500">
                                    {{ $event->location }}
                                </p>
                            @endif

                            {{-- Ringkasan --}}
                            @if ($event->excerpt)
                                <p class="mt-3 text-sm leading-6 text-slate-600">
                                    {{ $event->excerpt }}
                                </p>
                            @endif

                            {{-- Detail --}}
                            <a
                                href="{{ route('events.show', $event->slug) }}"
                                class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-leaf"
                            >
                                Detail agenda
                                <span aria-hidden="true">→</span>
                            </a>

                        </div>
                    </article>

            @if ($loop->last)
                </div>
            @endif

        @empty

            {{-- Kondisi belum ada agenda --}}
            <div class="rounded-2xl border border-[#e9eee9] bg-white px-6 py-16 text-center">

                <h2 class="font-display text-xl font-bold text-forest">
                    Belum ada agenda kegiatan
                </h2>

                <p class="mt-3 text-sm leading-7 text-slate-500">
                    Informasi agenda kegiatan akan ditampilkan di halaman ini
                    setelah dipublikasikan.
                </p>

            </div>

        @endforelse

        {{-- Pagination --}}
        @if ($events->hasPages())
            <div class="mt-10">
                {{ $events->links() }}
            </div>
        @endif

    </section>

</main>
@endsection
