@extends('layouts.admin')

@section('title', 'Dashboard Admin — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">

    {{-- Sambutan --}}
    <section aria-labelledby="welcome-title" class="relative overflow-hidden rounded-2xl bg-forest px-6 py-7 text-white shadow-sm sm:px-8 sm:py-9">
        <div class="relative z-10 max-w-2xl">
            <p class="text-xs font-extrabold uppercase tracking-[.16em] text-[#d9b84a]">
                Ringkasan portal
            </p>

            <h2 id="welcome-title" class="mt-3 font-display text-2xl font-extrabold tracking-tight sm:text-3xl">
                Selamat datang, {{ $identity['name'] }}
            </h2>

            <p class="mt-3 text-sm leading-6 text-white/75">
                Pantau pengelolaan konten dan perkembangan portal SUARA PELAJAR dari satu tempat.
            </p>

            <div class="mt-5 flex flex-wrap gap-2">
                <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white">
                    {{ $identity['role'] }}
                </span>

                <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white">
                    {{ $identity['unit'] }}
                </span>
            </div>
        </div>

        <div aria-hidden="true" class="absolute -right-10 -top-16 size-64 rounded-full border border-white/10"></div>
        <div aria-hidden="true" class="absolute -right-2 -top-8 size-44 rounded-full border border-white/10"></div>
    </section>

    {{-- Statistik --}}
    <section class="mt-7" aria-labelledby="statistics-title">
        <div class="mb-4">
            <p class="text-xs font-extrabold uppercase tracking-[.14em] text-leaf">
                Performa konten
            </p>

            <h3 id="statistics-title" class="mt-1 font-display text-lg font-bold text-forest">
                Statistik konten
            </h3>

            <p class="mt-1 text-sm text-slate-500">
                Data aktual berdasarkan cakupan akses akun Anda.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statistics as $statistic)
                <x-admin.stat-card
                    :label="$statistic['label']"
                    :value="$statistic['value']"
                    :description="$statistic['description']"
                    :icon="$statistic['icon']"
                />
            @endforeach
        </div>
    </section>

    {{-- Ringkasan status --}}
    <section class="mt-7" aria-labelledby="status-title">
        <div class="mb-4">
            <h3 id="status-title" class="font-display text-base font-bold text-forest">
                Status pengelolaan konten
            </h3>

            <p class="mt-1 text-xs text-slate-400">
                Rekap gabungan berita, artikel, agenda, dan album galeri.
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-4">
                <p class="text-xs font-bold text-amber-800">Draf</p>
                <p class="mt-2 font-display text-2xl font-extrabold text-amber-900">
                    {{ number_format($contentSummary['draft'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-amber-700">Konten belum diterbitkan</p>
            </div>

            <div class="rounded-2xl border border-green-100 bg-green-50/70 p-4">
                <p class="text-xs font-bold text-green-800">Terbit</p>
                <p class="mt-2 font-display text-2xl font-extrabold text-green-900">
                    {{ number_format($contentSummary['published'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-green-700">Konten berstatus terbit</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-bold text-slate-600">Diarsipkan</p>
                <p class="mt-2 font-display text-2xl font-extrabold text-slate-800">
                    {{ number_format($contentSummary['archived'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-slate-500">Konten yang diarsipkan</p>
            </div>
        </div>
    </section>

    {{-- Konten terbaru --}}
    <section class="mt-7" aria-labelledby="latest-title">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[.14em] text-leaf">
                    Pembaruan terakhir
                </p>

                <h3 id="latest-title" class="mt-1 font-display text-lg font-bold text-forest">
                    Konten terbaru
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                    Konten terakhir yang dibuat atau diperbarui melalui CMS.
                </p>
            </div>
        </div>

        @if ($latestItems->isEmpty())
            <x-admin.empty-state
                title="Belum ada konten"
                description="Konten yang dibuat atau diperbarui melalui CMS akan muncul di bagian ini."
                icon="spark"
            />
        @else
            <div class="overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white shadow-sm">
                <div class="divide-y divide-[#edf1ed]">
                    @foreach ($latestItems as $item)
                        <a
                            href="{{ $item['url'] }}"
                            class="flex flex-col gap-3 px-4 py-4 transition hover:bg-[#f8faf8] sm:flex-row sm:items-center sm:justify-between sm:px-5"
                        >
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#edf5ef] text-leaf">
                                    @if ($item['type'] === 'Berita')
                                        <x-admin.icon name="news" class="h-5 w-5" />
                                    @elseif ($item['type'] === 'Artikel')
                                        <x-admin.icon name="articles" class="h-5 w-5" />
                                    @elseif ($item['type'] === 'Agenda')
                                        <x-admin.icon name="events" class="h-5 w-5" />
                                    @else
                                        <x-admin.icon name="gallery" class="h-5 w-5" />
                                    @endif
                                </span>

                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-forest">
                                        {{ $item['title'] }}
                                    </p>

                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $item['type'] }}
                                        <span class="mx-1">·</span>
                                        {{ $item['updated_at']->format('d M Y, H:i') }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 pl-[52px] sm:pl-0">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold',
                                    'bg-amber-50 text-amber-800' => $item['status_tone'] === 'amber',
                                    'bg-green-50 text-green-800' => $item['status_tone'] === 'green',
                                    'bg-slate-100 text-slate-600' => $item['status_tone'] === 'slate',
                                ])>
                                    {{ $item['status'] }}
                                </span>

                                <span class="text-sm text-leaf" aria-hidden="true">→</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    {{-- Akses cepat --}}
    <section class="mt-7" aria-labelledby="quick-access-title">
        <h3 id="quick-access-title" class="font-display text-base font-bold text-forest">
            Akses cepat
        </h3>

        <p class="mt-1 text-xs text-slate-400">
            Buka modul pengelolaan konten.
        </p>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @can('viewAny', App\Models\News::class)
                <a href="{{ route('admin.news.index') }}" class="rounded-xl border border-[#e5ebe6] bg-white p-4 transition hover:-translate-y-0.5 hover:border-[#b9d4c2] hover:shadow-sm">
                    <span class="text-sm font-bold text-forest">Kelola Berita</span>
                    <span class="mt-1 block text-xs text-slate-400">Buka manajemen berita →</span>
                </a>
            @endcan

            @can('viewAny', App\Models\Article::class)
                <a href="{{ route('admin.articles.index') }}" class="rounded-xl border border-[#e5ebe6] bg-white p-4 transition hover:-translate-y-0.5 hover:border-[#b9d4c2] hover:shadow-sm">
                    <span class="text-sm font-bold text-forest">Kelola Artikel</span>
                    <span class="mt-1 block text-xs text-slate-400">Buka manajemen artikel →</span>
                </a>
            @endcan

            @can('viewAny', App\Models\Event::class)
                <a href="{{ route('admin.events.index') }}" class="rounded-xl border border-[#e5ebe6] bg-white p-4 transition hover:-translate-y-0.5 hover:border-[#b9d4c2] hover:shadow-sm">
                    <span class="text-sm font-bold text-forest">Kelola Agenda</span>
                    <span class="mt-1 block text-xs text-slate-400">Buka manajemen agenda →</span>
                </a>
            @endcan

            @can('viewAny', App\Models\GalleryAlbum::class)
                <a href="{{ route('admin.gallery.index') }}" class="rounded-xl border border-[#e5ebe6] bg-white p-4 transition hover:-translate-y-0.5 hover:border-[#b9d4c2] hover:shadow-sm">
                    <span class="text-sm font-bold text-forest">Kelola Galeri</span>
                    <span class="mt-1 block text-xs text-slate-400">Buka manajemen galeri →</span>
                </a>
            @endcan
        </div>
    </section>

</x-admin.panel-layout>
@endsection
