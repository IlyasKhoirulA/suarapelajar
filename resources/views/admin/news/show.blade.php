@extends('layouts.admin')

@section('title', 'Detail Berita — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    @php
        $statusLabel = match ($news->status) {
            App\Enums\NewsStatus::Draft => 'Draf',
            App\Enums\NewsStatus::Published => 'Terbit',
            App\Enums\NewsStatus::Archived => 'Diarsipkan',
        };
    @endphp
    <div class="mx-auto max-w-4xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.news.index') }}" class="text-sm font-bold text-leaf hover:text-forest focus:outline-none focus:underline">&larr; Kembali ke daftar berita</a>
            @can('update', $news)
                <a href="{{ route('admin.news.edit', $news) }}" class="inline-flex min-h-10 items-center rounded-xl bg-forest px-4 text-sm font-bold text-white hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf">Edit berita</a>
            @endcan
        </div>

        <article class="mt-5 overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white shadow-sm">
            @if ($news->featured_image_path && Illuminate\Support\Facades\Storage::disk('public')->exists($news->featured_image_path))
                <img src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($news->featured_image_path) }}" alt="Gambar utama {{ $news->title }}" class="max-h-[28rem] w-full object-cover">
            @else
                <div class="grid min-h-56 place-items-center bg-[#f5f8f5] text-leaf" role="img" aria-label="Gambar utama berita tidak tersedia"><div class="text-center"><x-admin.icon name="news" class="mx-auto h-10 w-10" /><p class="mt-2 text-sm font-semibold text-slate-500">Gambar berita tidak tersedia</p></div></div>
            @endif
            <div class="p-5 sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold',
                        'bg-amber-50 text-amber-800' => $news->status === App\Enums\NewsStatus::Draft,
                        'bg-green-50 text-green-800' => $news->status === App\Enums\NewsStatus::Published,
                        'bg-slate-100 text-slate-600' => $news->status === App\Enums\NewsStatus::Archived,
                    ])>{{ $statusLabel }}</span>
                    <span class="text-xs text-slate-400">{{ $news->category?->name ?? 'Tanpa kategori' }}</span>
                </div>
                <h2 class="mt-4 font-display text-2xl font-extrabold leading-tight tracking-[-.035em] text-forest sm:text-3xl">{{ $news->title }}</h2>
                <p class="mt-3 text-sm text-slate-500">{{ $news->author_name ?: $news->user?->name }} · {{ $news->organizationalUnit?->name }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $news->published_at?->locale('id')->translatedFormat('d F Y, H:i') ?? 'Belum dipublikasikan' }}</p>
                @if ($news->excerpt)
                    <p class="mt-6 border-l-2 border-[#d9c27f] pl-4 text-base font-medium leading-7 text-slate-600">{{ $news->excerpt }}</p>
                @endif
                <div class="news-article-body mt-7 break-words text-sm leading-7 text-slate-700">{!! $contentHtml !!}</div>
                <div class="mt-8 border-t border-[#edf1ed] pt-4 text-xs text-slate-400">Slug: {{ $news->slug }}</div>
            </div>
        </article>
    </div>
</x-admin.panel-layout>
@endsection
