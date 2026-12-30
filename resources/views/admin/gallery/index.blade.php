@extends('layouts.admin')

@section('title', 'Manajemen Galeri — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    <div class="mb-6 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <nav aria-label="Breadcrumb halaman" class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
                <a href="{{ route('admin.dashboard') }}" class="transition hover:text-leaf">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span class="font-bold text-leaf" aria-current="page">Manajemen Galeri</span>
            </nav>
            <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">Dokumentasi kegiatan</p>
            <h2 class="mt-2 font-display text-2xl font-extrabold tracking-[-.035em] text-forest sm:text-3xl">Manajemen Galeri</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
                Kelola album foto dan dokumentasi kegiatan sesuai cakupan unit organisasi Anda.
            </p>
        </div>

        @can('create', App\Models\GalleryAlbum::class)
            <a href="{{ route('admin.gallery.create') }}"
                class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-xl bg-forest px-5 text-sm font-bold text-white shadow-md shadow-forest/15 transition hover:-translate-y-0.5 hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf focus:ring-offset-2">
                <span aria-hidden="true" class="mr-2 text-xl leading-none">+</span>
                Tambah Album
            </a>
        @endcan
    </div>

    @if (session('status'))
        <div role="status" class="mb-6 flex items-center gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-green-100" aria-hidden="true">✓</span>
            {{ session('status') }}
        </div>
    @endif

    <section aria-label="Ringkasan galeri" class="mb-7 grid gap-4 sm:grid-cols-3">
        @foreach ([
            ['label' => 'Total Draf', 'value' => $statistics['draft'], 'icon' => 'gallery', 'tone' => 'amber'],
            ['label' => 'Total Terbit', 'value' => $statistics['published'], 'icon' => 'spark', 'tone' => 'green'],
            ['label' => 'Total Diarsipkan', 'value' => $statistics['archived'], 'icon' => 'articles', 'tone' => 'slate'],
        ] as $statistic)
            <article class="relative overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="absolute -right-4 -top-5 size-24 rounded-full bg-[#f5f8f5]" aria-hidden="true"></span>
                <div class="relative flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold text-slate-500">{{ $statistic['label'] }}</p>
                        <p class="mt-2 font-display text-3xl font-extrabold tracking-tight text-forest">
                            {{ number_format($statistic['value'], 0, ',', '.') }}
                        </p>
                    </div>
                    <span @class([
                        'grid size-11 shrink-0 place-items-center rounded-xl',
                        'bg-amber-50 text-amber-700' => $statistic['tone'] === 'amber',
                        'bg-[#e9f2ec] text-leaf' => $statistic['tone'] === 'green',
                        'bg-slate-100 text-slate-600' => $statistic['tone'] === 'slate',
                    ])>
                        <x-admin.icon :name="$statistic['icon']" class="h-5 w-5" />
                    </span>
                </div>
                <p class="relative mt-3 text-[11px] text-slate-400">Dalam cakupan unit yang dapat Anda kelola</p>
            </article>
        @endforeach
    </section>

    <form method="GET" action="{{ route('admin.gallery.index') }}"
        class="grid gap-4 rounded-2xl border border-[#e5ebe6] bg-white p-4 shadow-sm sm:p-5 md:grid-cols-[minmax(14rem,1.25fr)_minmax(10rem,.7fr)_auto] md:items-end">
        <div>
            <label for="gallery-search" class="mb-1.5 block text-xs font-bold text-slate-600">Cari album</label>
            <input id="gallery-search" name="search" type="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari berdasarkan judul album..."
                class="min-h-11 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15">
        </div>

        <div>
            <label for="gallery-status" class="mb-1.5 block text-xs font-bold text-slate-600">Status</label>
            <select id="gallery-status" name="status"
                class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15">
                <option value="">Semua status</option>
                @foreach (App\Enums\GalleryAlbumStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                        {{ match ($status) {
                            App\Enums\GalleryAlbumStatus::Draft => 'Draf',
                            App\Enums\GalleryAlbumStatus::Published => 'Terbit',
                            App\Enums\GalleryAlbumStatus::Archived => 'Diarsipkan',
                        } }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="min-h-11 flex-1 rounded-xl bg-[#e9f2ec] px-4 text-sm font-bold text-forest transition hover:bg-[#dceadd] focus:outline-none focus:ring-2 focus:ring-leaf">
                Terapkan
            </button>
            <a href="{{ route('admin.gallery.index') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-leaf">
                Reset
            </a>
        </div>
    </form>

    <section class="mt-6" aria-label="Daftar album galeri">
        @if ($albums->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#cbdccf] bg-white px-5 py-12 text-center shadow-sm sm:px-8">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-[#edf5ef] text-leaf">
                    <x-admin.icon name="gallery" class="h-7 w-7" />
                </span>
                <h3 class="mt-4 font-display text-lg font-extrabold text-forest">Belum ada album galeri</h3>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                    Album yang sesuai dengan pencarian dan filter akan tampil di sini. Mulai dengan membuat album pertama.
                </p>
                @can('create', App\Models\GalleryAlbum::class)
                    <a href="{{ route('admin.gallery.create') }}"
                        class="mt-5 inline-flex min-h-10 items-center rounded-xl bg-forest px-4 text-sm font-bold text-white transition hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf focus:ring-offset-2">
                        + Buat album pertama
                    </a>
                @endcan
            </div>
        @else
            <div class="mb-3 flex items-center justify-between gap-3 px-1">
                <p class="text-xs font-semibold text-slate-500">
                    {{ number_format($albums->total(), 0, ',', '.') }} album ditemukan
                </p>
                <p class="text-[11px] text-slate-400">Diperbarui terbaru</p>
            </div>

            <div class="overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[950px] border-collapse text-left">
                        <thead class="bg-[#f7f9f7] text-[10px] font-extrabold uppercase tracking-[.12em] text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Album</th>
                                <th scope="col" class="px-4 py-3.5">Jumlah Foto</th>
                                <th scope="col" class="px-4 py-3.5">Pembuat</th>
                                <th scope="col" class="px-4 py-3.5">Unit Organisasi</th>
                                <th scope="col" class="px-4 py-3.5">Status</th>
                                <th scope="col" class="px-4 py-3.5">Tanggal Publikasi</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#edf1ed]">
                            @foreach ($albums as $item)
                                @php
                                    $statusLabel = match ($item->status) {
                                        App\Enums\GalleryAlbumStatus::Draft => 'Draf',
                                        App\Enums\GalleryAlbumStatus::Published => 'Terbit',
                                        App\Enums\GalleryAlbumStatus::Archived => 'Diarsipkan',
                                    };

                                    $cover = $item->photos->first();
                                @endphp

                                <tr class="align-middle transition-colors hover:bg-[#fbfcfb]">
                                    <td class="px-5 py-3.5">
                                        <div class="flex min-w-[260px] items-center gap-3">
                                            @if ($cover && Illuminate\Support\Facades\Storage::disk('public')->exists($cover->image_path))
                                                <img src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($cover->image_path) }}"
                                                    alt="" class="size-14 shrink-0 rounded-xl border border-slate-100 object-cover">
                                            @else
                                                <span class="grid size-14 shrink-0 place-items-center rounded-xl border border-[#e5ebe6] bg-[#f5f8f5] text-leaf"
                                                    role="img" aria-label="Foto album tidak tersedia">
                                                    <x-admin.icon name="gallery" class="h-5 w-5" />
                                                </span>
                                            @endif

                                            <div class="min-w-0">
                                                <a href="{{ route('admin.gallery.show', $item) }}"
                                                    class="line-clamp-2 font-bold leading-5 text-forest hover:text-leaf focus:outline-none focus:underline">
                                                    {{ $item->title }}
                                                </a>
                                                <p class="mt-1 truncate text-[11px] text-slate-400">{{ $item->slug }}</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-4 py-4 text-sm text-slate-600">
                                        {{ number_format($item->photos_count, 0, ',', '.') }} foto
                                    </td>

                                    <td class="px-4 py-4 text-sm text-slate-600">
                                        {{ $item->user?->name ?? '—' }}
                                    </td>

                                    <td class="px-4 py-4 text-sm text-slate-600">
                                        {{ $item->organizationalUnit?->name ?? '—' }}
                                    </td>

                                    <td class="px-4 py-4">
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold',
                                            'bg-amber-50 text-amber-800' => $item->status === App\Enums\GalleryAlbumStatus::Draft,
                                            'bg-green-50 text-green-800' => $item->status === App\Enums\GalleryAlbumStatus::Published,
                                            'bg-slate-100 text-slate-600' => $item->status === App\Enums\GalleryAlbumStatus::Archived,
                                        ])>
                                            <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                            {{ $statusLabel }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600">
                                        {{ $item->published_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '—' }}
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="flex justify-end gap-1.5">
                                            @can('view', $item)
                                                <a href="{{ route('admin.gallery.show', $item) }}"
                                                    class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-leaf">
                                                    Detail
                                                </a>
                                            @endcan

                                            @can('update', $item)
                                                <a href="{{ route('admin.gallery.edit', $item) }}"
                                                    class="rounded-lg border border-[#c9ddcd] px-2.5 py-1.5 text-xs font-bold text-forest transition hover:bg-[#f0f6f1] focus:outline-none focus:ring-2 focus:ring-leaf">
                                                    Edit
                                                </a>
                                            @endcan

                                            @can('delete', $item)
                                                <form method="POST" action="{{ route('admin.gallery.destroy', $item) }}"
                                                    onsubmit="return confirm('Hapus album ini? Album akan dipindahkan ke arsip terhapus.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-bold text-red-700 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-300">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-[#edf1ed] px-4 py-3 sm:px-5">
                    {{ $albums->links() }}
                </div>
            </div>
        @endif
    </section>
</x-admin.panel-layout>
@endsection
