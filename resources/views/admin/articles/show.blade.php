@extends('layouts.admin')

@section('title', $pageTitle.' — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    @php
        $statusLabel = match ($article->status) {
            App\Enums\ArticleStatus::Draft => 'Draf',
            App\Enums\ArticleStatus::Published => 'Terbit',
            App\Enums\ArticleStatus::Archived => 'Diarsipkan',
        };
    @endphp
    <div class="mx-auto max-w-4xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.articles.index') }}" class="text-sm font-bold text-leaf hover:text-forest focus:outline-none focus:underline">&larr; Kembali ke daftar artikel</a>
            <div class="flex flex-wrap gap-2">
                @can('view', $article)
                    <a href="{{ route('admin.articles.preview', $article) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-600 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-leaf">Pratinjau aman</a>
                @endcan
                @can('update', $article)
                    <a href="{{ route('admin.articles.edit', $article) }}" class="inline-flex min-h-10 items-center rounded-xl bg-forest px-4 text-sm font-bold text-white hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf">Edit artikel</a>
                @endcan
                @can('delete', $article)
                    <form method="POST" action="{{ route('admin.articles.destroy', $article) }}" onsubmit="return confirm('Hapus artikel ini dari daftar aktif?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex min-h-10 items-center rounded-xl border border-red-200 bg-white px-4 text-sm font-bold text-red-700 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-300">Hapus</button>
                    </form>
                @endcan
            </div>
        </div>

        @if ($isPreview)
            <div role="status" class="mt-5 rounded-xl border border-[#eadfbf] bg-[#fcfaf4] px-4 py-3 text-sm text-slate-700">
                Pratinjau privat: artikel ini tidak ditampilkan melalui halaman publik. Status saat ini: <strong>{{ $statusLabel }}</strong>.
            </div>
        @endif

        <article class="mt-5 overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white shadow-sm">
            @if ($article->featured_image_path && Illuminate\Support\Facades\Storage::disk('public')->exists($article->featured_image_path))
                <img src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($article->featured_image_path) }}" alt="Gambar utama {{ $article->title }}" class="max-h-[28rem] w-full object-cover">
            @else
                <div class="grid min-h-56 place-items-center bg-[#f5f8f5] text-leaf" role="img" aria-label="Gambar utama artikel tidak tersedia"><div class="text-center"><x-admin.icon name="articles" class="mx-auto h-10 w-10" /><p class="mt-2 text-sm font-semibold text-slate-500">Gambar artikel tidak tersedia</p></div></div>
            @endif
            <div class="p-5 sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold',
                        'bg-amber-50 text-amber-800' => $article->status === App\Enums\ArticleStatus::Draft,
                        'bg-green-50 text-green-800' => $article->status === App\Enums\ArticleStatus::Published,
                        'bg-slate-100 text-slate-600' => $article->status === App\Enums\ArticleStatus::Archived,
                    ])>{{ $statusLabel }}</span>
                    <span class="text-xs text-slate-400">{{ $article->articleCategory?->name ?? 'Tanpa kategori' }}</span>
                    <span class="text-xs text-slate-300" aria-hidden="true">·</span>
                    <span class="text-xs text-slate-400">{{ $article->articleType?->name ?? 'Tanpa jenis' }}</span>
                </div>
                <h2 class="mt-4 font-display text-2xl font-extrabold leading-tight tracking-[-.035em] text-forest sm:text-3xl">{{ $article->title }}</h2>
                <p class="mt-3 text-sm text-slate-500">{{ $article->author_name ?: $article->user?->name }} · {{ $article->organizationalUnit?->name }}</p>
                <p class="mt-1 text-xs text-slate-400">Dibuat {{ $article->created_at?->locale('id')->translatedFormat('d F Y, H:i') }} · {{ $article->published_at?->locale('id')->translatedFormat('d F Y, H:i') ?? 'Belum dipublikasikan' }}</p>
                @if ($article->excerpt)
                    <p class="mt-6 border-l-2 border-[#d9c27f] pl-4 text-base font-medium leading-7 text-slate-600">{{ $article->excerpt }}</p>
                @endif
                <div class="news-article-body mt-7 break-words text-sm leading-7 text-slate-700">{!! $contentHtml !!}</div>
                <div class="mt-8 border-t border-[#edf1ed] pt-4 text-xs text-slate-400">Slug: {{ $article->slug }}</div>
            </div>
        </article>
    </div>
</x-admin.panel-layout>
@endsection
