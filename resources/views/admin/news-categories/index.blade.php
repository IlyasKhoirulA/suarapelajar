@extends('layouts.admin')

@section('title', 'Kategori Berita — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">

    <div class="mb-6 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <nav aria-label="Breadcrumb halaman" class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin.dashboard') }}" class="transition hover:text-leaf">Dashboard</a>
                <span>/</span>
                <a href="{{ route('admin.news.index') }}" class="transition hover:text-leaf">Berita</a>
                <span>/</span>
                <span class="font-bold text-leaf" aria-current="page">Kategori Berita</span>
            </nav>

            <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">
                Pengaturan berita
            </p>
            <h2 class="mt-2 font-display text-2xl font-extrabold tracking-[-.035em] text-forest sm:text-3xl">
                Kategori Berita
            </h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
                Kelola kategori untuk mengelompokkan berita organisasi sesuai cakupan unit.
            </p>
        </div>

        @can('create', \App\Models\Category::class)
            <a href="{{ route('admin.news-categories.create') }}"
                class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-xl bg-forest px-5 text-sm font-bold text-white shadow-md shadow-forest/15 transition hover:bg-[#1d6043]">
                <span aria-hidden="true" class="mr-2 text-xl leading-none">+</span>
                Tambah Kategori
            </a>
        @endcan
    </div>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
            {{ session('status') }}
        </div>
    @endif

    <form method="GET" action="{{ route('admin.news-categories.index') }}"
        class="mb-5 grid gap-3 rounded-2xl border border-[#e5ebe6] bg-white p-4 shadow-sm sm:grid-cols-[minmax(14rem,1fr)_auto_auto] sm:items-end">

        <div>
            <label for="search" class="mb-1.5 block text-xs font-bold text-slate-600">
                Cari berdasarkan nama
            </label>
            <input id="search" name="search" type="search"
                value="{{ $filters['search'] ?? '' }}"
                maxlength="255"
                placeholder="Nama kategori berita"
                class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15">
        </div>

        <button type="submit"
            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-forest px-5 text-sm font-bold text-white transition hover:bg-[#1d6043]">
            Cari
        </button>

        @if (! empty($filters['search']))
            <a href="{{ route('admin.news-categories.index') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                Hapus filter
            </a>
        @endif
    </form>

    <section aria-label="Daftar kategori berita"
        class="overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white shadow-sm">

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-[#f8faf8] text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-4">Nama Kategori</th>
                        <th scope="col" class="px-5 py-4">Slug</th>
                        <th scope="col" class="px-5 py-4">Cakupan</th>
                        <th scope="col" class="px-5 py-4">Status</th>
                        <th scope="col" class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-[#edf1ed]">
                    @forelse ($categories as $category)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-bold text-forest">{{ $category->name }}</p>
                                @if ($category->description)
                                    <p class="mt-1 max-w-md truncate text-xs text-slate-500">
                                        {{ $category->description }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <code class="text-xs text-slate-600">{{ $category->slug }}</code>
                            </td>

                            <td class="px-5 py-4 text-xs text-slate-600">
                                {{ $category->organizationalUnit?->name ?? 'Global' }}
                            </td>

                            <td class="px-5 py-4">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold',
                                    'bg-green-50 text-green-700' => $category->is_active,
                                    'bg-slate-100 text-slate-600' => ! $category->is_active,
                                ])>
                                    {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    @can('update', $category)
                                        <a href="{{ route('admin.news-categories.edit', $category) }}"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                                            Edit
                                        </a>
                                    @endcan

                                    @can('toggleActive', $category)
                                        <form method="POST"
                                            action="{{ route('admin.news-categories.active', $category) }}">
                                            @csrf
                                            @method('PATCH')

                                            <input type="hidden" name="is_active"
                                                value="{{ $category->is_active ? 0 : 1 }}">

                                            <button type="submit"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                                                {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12">
                                <x-admin.empty-state
                                    title="Belum ada kategori berita"
                                    description="Tambahkan kategori berita atau ubah kata pencarian Anda."
                                    icon="articles" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="border-t border-[#edf1ed] px-5 py-4">
                {{ $categories->links() }}
            </div>
        @endif
    </section>

</x-admin.panel-layout>
@endsection