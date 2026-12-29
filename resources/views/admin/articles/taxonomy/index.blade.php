@extends('layouts.admin')

@section('title', $definition['title'].' — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    <div class="mb-6 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <nav aria-label="Breadcrumb halaman" class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin.dashboard') }}" class="transition hover:text-leaf focus:outline-none focus:underline">Dashboard</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('admin.articles.index') }}" class="transition hover:text-leaf focus:outline-none focus:underline">Artikel</a>
                <span aria-hidden="true">/</span>
                <span class="font-bold text-leaf" aria-current="page">{{ $definition['title'] }}</span>
            </nav>
            <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">Pengaturan artikel</p>
            <h2 class="mt-2 font-display text-2xl font-extrabold tracking-[-.035em] text-forest sm:text-3xl">{{ $definition['title'] }}</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Kelola pilihan {{ strtolower($definition['title']) }} yang tersedia untuk konten dalam cakupan unit Anda.</p>
        </div>
        @can('create', $definition['model'])
            <a href="{{ route($definition['routePrefix'].'.create') }}" class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-xl bg-forest px-5 text-sm font-bold text-white shadow-md shadow-forest/15 transition hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf focus:ring-offset-2">
                <span aria-hidden="true" class="mr-2 text-xl leading-none">+</span> Tambah {{ $definition['singular'] }}
            </a>
        @endcan
    </div>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">{{ session('status') }}</div>
    @endif

    <form method="GET" action="{{ route($definition['routePrefix'].'.index') }}" class="mb-5 grid gap-3 rounded-2xl border border-[#e5ebe6] bg-white p-4 shadow-sm sm:grid-cols-[minmax(14rem,1fr)_auto_auto] sm:items-end">
        <div>
            <label for="search" class="mb-1.5 block text-xs font-bold text-slate-600">Cari berdasarkan nama</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" maxlength="255" placeholder="Nama {{ strtolower($definition['singular']) }}" class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15">
        </div>
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-forest px-5 text-sm font-bold text-white transition hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf">Cari</button>
        @if (! empty($filters['search']))
            <a href="{{ route($definition['routePrefix'].'.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-bold text-slate-600 transition hover:bg-slate-50">Hapus filter</a>
        @endif
    </form>

    <section aria-label="Daftar {{ strtolower($definition['title']) }}" class="overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-[#f8faf8] text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-4">Nama</th>
                        <th scope="col" class="px-5 py-4">Slug</th>
                        <th scope="col" class="px-5 py-4">Cakupan</th>
                        <th scope="col" class="px-5 py-4">Status</th>
                        <th scope="col" class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#edf1ed]">
                    @forelse ($records as $record)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-bold text-forest">{{ $record->name }}</p>
                                @if ($record->description)
                                    <p class="mt-1 max-w-md truncate text-xs text-slate-500">{{ $record->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4"><code class="text-xs text-slate-600">{{ $record->slug }}</code></td>
                            <td class="px-5 py-4 text-xs text-slate-600">{{ $record->organizationalUnit?->name ?? 'Global' }}</td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold',
                                    'bg-green-50 text-green-700' => $record->is_active,
                                    'bg-slate-100 text-slate-600' => ! $record->is_active,
                                ])>{{ $record->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    @can('update', $record)
                                        <a href="{{ route($definition['routePrefix'].'.edit', $record) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-bold text-slate-600 transition hover:bg-slate-50">Edit</a>
                                        <form method="POST" action="{{ route($definition['routePrefix'].'.status', $record) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $record->is_active ? 0 : 1 }}">
                                            <button type="submit" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-bold text-slate-600 transition hover:bg-slate-50">{{ $record->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12"><x-admin.empty-state title="Belum ada data" description="Tambahkan data atau ubah kata pencarian Anda." icon="articles" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($records->hasPages())
            <div class="border-t border-[#edf1ed] px-5 py-4">{{ $records->links() }}</div>
        @endif
    </section>
</x-admin.panel-layout>
@endsection
