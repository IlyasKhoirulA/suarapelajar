@extends('layouts.admin')

@section('title', 'Detail Agenda — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    @php
        $statusLabel = match ($event->status) {
            App\Enums\EventStatus::Draft => 'Draf',
            App\Enums\EventStatus::Published => 'Terbit',
            App\Enums\EventStatus::Archived => 'Diarsipkan',
        };
    @endphp

    <div class="mx-auto max-w-4xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.events.index') }}" class="text-sm font-bold text-leaf hover:text-forest focus:outline-none focus:underline">&larr; Kembali ke daftar agenda</a>
            @can('update', $event)
                <a href="{{ route('admin.events.edit', $event) }}" class="inline-flex min-h-10 items-center rounded-xl bg-forest px-4 text-sm font-bold text-white hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf">Edit agenda</a>
            @endcan
        </div>

        <article class="mt-5 overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white shadow-sm">
            @if ($event->featured_image_path && Illuminate\Support\Facades\Storage::disk('public')->exists($event->featured_image_path))
                <img src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($event->featured_image_path) }}" alt="Gambar utama {{ $event->title }}" class="max-h-[28rem] w-full object-cover">
            @else
                <div class="grid min-h-56 place-items-center bg-[#f5f8f5] text-leaf" role="img" aria-label="Gambar utama agenda tidak tersedia">
                    <div class="text-center">
                        <x-admin.icon name="gallery" class="mx-auto h-10 w-10" />
                        <p class="mt-2 text-sm font-semibold text-slate-500">Gambar agenda tidak tersedia</p>
                    </div>
                </div>
            @endif

            <div class="p-5 sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold',
                        'bg-amber-50 text-amber-800' => $event->status === App\Enums\EventStatus::Draft,
                        'bg-green-50 text-green-800' => $event->status === App\Enums\EventStatus::Published,
                        'bg-slate-100 text-slate-600' => $event->status === App\Enums\EventStatus::Archived,
                    ])>{{ $statusLabel }}</span>
                    <span class="text-xs text-slate-400">{{ $event->organizer ?: 'Penyelenggara belum ditentukan' }}</span>
                </div>

                <h2 class="mt-4 font-display text-2xl font-extrabold leading-tight tracking-[-.035em] text-forest sm:text-3xl">{{ $event->title }}</h2>

                <p class="mt-3 text-sm text-slate-500">
                    {{ $event->user?->name ?? 'Pengguna' }} · {{ $event->organizationalUnit?->name }}
                </p>

                <div class="mt-6 grid gap-3 rounded-xl bg-[#f8faf8] p-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Mulai kegiatan</p>
                        <p class="mt-1 text-sm font-bold text-forest">{{ $event->start_at?->locale('id')->translatedFormat('l, d F Y · H:i') ?? 'Belum ditentukan' }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Selesai kegiatan</p>
                        <p class="mt-1 text-sm font-bold text-forest">{{ $event->end_at?->locale('id')->translatedFormat('l, d F Y · H:i') ?? 'Tidak ditentukan' }}</p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Lokasi</p>
                        <p class="mt-1 text-sm font-semibold text-slate-700">{{ $event->location ?: 'Belum ditentukan' }}</p>
                    </div>
                </div>

                @if ($event->excerpt)
                    <p class="mt-6 border-l-2 border-[#d9c27f] pl-4 text-base font-medium leading-7 text-slate-600">{{ $event->excerpt }}</p>
                @endif

                <div class="news-article-body mt-7 break-words text-sm leading-7 text-slate-700">{!! $contentHtml !!}</div>

                <div class="mt-8 border-t border-[#edf1ed] pt-4 text-xs text-slate-400">
                    <p>Slug: {{ $event->slug }}</p>
                    <p class="mt-1">Dipublikasikan: {{ $event->published_at?->locale('id')->translatedFormat('d F Y, H:i') ?? 'Belum dipublikasikan' }}</p>
                </div>
            </div>
        </article>
    </div>
</x-admin.panel-layout>
@endsection
