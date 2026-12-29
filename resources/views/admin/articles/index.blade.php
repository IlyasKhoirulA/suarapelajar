@extends('layouts.admin')

@section('title', 'Manajemen Artikel — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    <div class="mb-6 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <nav aria-label="Breadcrumb halaman" class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin.dashboard') }}" class="transition hover:text-leaf focus:outline-none focus:underline">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span class="font-bold text-leaf" aria-current="page">Manajemen Artikel</span>
            </nav>
            <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">Ruang redaksi</p>
            <h2 class="mt-2 font-display text-2xl font-extrabold tracking-[-.035em] text-forest sm:text-3xl">Manajemen Artikel</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Kelola draf, publikasi, dan arsip artikel sesuai cakupan unit organisasi Anda.</p>
        </div>
        @can('create', App\Models\Article::class)
            <a href="{{ route('admin.articles.create') }}" class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-xl bg-forest px-5 text-sm font-bold text-white shadow-md shadow-forest/15 transition hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf focus:ring-offset-2">
                <span aria-hidden="true" class="mr-2 text-xl leading-none">+</span> Tambah Artikel
            </a>
        @endcan
    </div>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">{{ session('status') }}</div>
    @endif

    <form method="GET" action="{{ route('admin.articles.index') }}" class="mb-5 grid gap-4 rounded-2xl border border-[#e5ebe6] bg-white p-4 shadow-sm sm:p-5 xl:grid-cols-[minmax(14rem,1.2fr)_minmax(11rem,.8fr)_minmax(11rem,.8fr)_minmax(10rem,.7fr)_auto] xl:items-end">
        <div>
            <label for="article-search" class="mb-1.5 block text-xs font-bold text-slate-600">Cari artikel</label>
            <input id="article-search" name="search" type="search" maxlength="255" value="{{ $filters['search'] ?? '' }}" placeholder="Judul artikel" class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15">
        </div>
        <div>
            <label for="article-category" class="mb-1.5 block text-xs font-bold text-slate-600">Kategori</label>
            <select id="article-category" name="category" class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="article-type" class="mb-1.5 block text-xs font-bold text-slate-600">Jenis</label>
            <select id="article-type" name="type" class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15">
                <option value="">Semua jenis</option>
                @foreach ($types as $type)
                    <option value="{{ $type->id }}" @selected((string) ($filters['type'] ?? '') === (string) $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="article-status" class="mb-1.5 block text-xs font-bold text-slate-600">Status</label>
            <select id="article-status" name="status" class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15">
                <option value="">Semua status</option>
                <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draf</option>
                <option value="published" @selected(($filters['status'] ?? '') === 'published')>Terbit</option>
                <option value="archived" @selected(($filters['status'] ?? '') === 'archived')>Diarsipkan</option>
            </select>
        </div>
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-forest px-5 text-sm font-bold text-white transition hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf">Terapkan</button>
    </form>

    <section aria-label="Daftar artikel" class="overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] text-left text-sm">
                <thead class="bg-[#f8faf8] text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-4">Artikel</th>
                        <th scope="col" class="px-5 py-4">Kategori / Jenis</th>
                        <th scope="col" class="px-5 py-4">Unit</th>
                        <th scope="col" class="px-5 py-4">Status</th>
                        <th scope="col" class="px-5 py-4">Dibuat</th>
                        <th scope="col" class="px-5 py-4">Publikasi</th>
                        <th scope="col" class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf1ed]">
                    @forelse ($articles as $article)
                        @php
                            $statusLabel = match ($article->status) {
                                App\Enums\ArticleStatus::Draft => 'Draf',
                                App\Enums\ArticleStatus::Published => 'Terbit',
                                App\Enums\ArticleStatus::Archived => 'Diarsipkan',
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-4">
                                <p class="max-w-sm font-bold text-forest">{{ $article->title }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ $article->author_name ?: $article->user?->name }}</p>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600">
                                <p>{{ $article->articleCategory?->name ?? 'Tanpa kategori' }}</p>
                                <p class="mt-1 text-slate-400">{{ $article->articleType?->name ?? 'Tanpa jenis' }}</p>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600">{{ $article->organizationalUnit?->name }}</td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold',
                                    'bg-amber-50 text-amber-800' => $article->status === App\Enums\ArticleStatus::Draft,
                                    'bg-green-50 text-green-800' => $article->status === App\Enums\ArticleStatus::Published,
                                    'bg-slate-100 text-slate-600' => $article->status === App\Enums\ArticleStatus::Archived,
                                ])>{{ $statusLabel }}</span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $article->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-5 py-4 text-xs text-slate-500">{{ $article->published_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    @can('view', $article)
                                        <a href="{{ route('admin.articles.show', $article) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-bold text-slate-600 transition hover:bg-slate-50">Detail</a>
                                    @endcan
                                    @can('update', $article)
                                        <a href="{{ route('admin.articles.edit', $article) }}" class="inline-flex min-h-9 items-center rounded-lg bg-[#e9f2ec] px-3 text-xs font-bold text-forest transition hover:bg-[#dceadd]">Edit</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12"><x-admin.empty-state title="Belum ada artikel" description="Tambahkan artikel atau ubah filter pencarian Anda." icon="articles" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($articles->hasPages())
            <div class="border-t border-[#edf1ed] px-5 py-4">{{ $articles->links() }}</div>
        @endif
    </section>
</x-admin.panel-layout>
@endsection
