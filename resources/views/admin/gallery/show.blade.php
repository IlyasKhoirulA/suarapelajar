@extends('layouts.admin')

@section('title', 'Detail Album Galeri — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">

    @php
        $statusLabel = match ($album->status) {
            App\Enums\GalleryAlbumStatus::Draft => 'Draf',
            App\Enums\GalleryAlbumStatus::Published => 'Terbit',
            App\Enums\GalleryAlbumStatus::Archived => 'Diarsipkan',
        };

        $statusClass = match ($album->status) {
            App\Enums\GalleryAlbumStatus::Draft => 'bg-amber-50 text-amber-800',
            App\Enums\GalleryAlbumStatus::Published => 'bg-green-50 text-green-800',
            App\Enums\GalleryAlbumStatus::Archived => 'bg-slate-100 text-slate-600',
        };
    @endphp

    <div class="mb-6">
        <nav class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-leaf">Dashboard</a>
            <span>/</span>
            <a href="{{ route('admin.gallery.index') }}" class="hover:text-leaf">Galeri</a>
            <span>/</span>
            <span class="font-bold text-leaf">Detail Album</span>
        </nav>

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">Dokumentasi kegiatan</p>
                <h2 class="mt-2 font-display text-2xl font-extrabold text-forest sm:text-3xl">
                    Detail Album
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Informasi album dan foto dokumentasi kegiatan.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2">
                <a href="{{ route('admin.gallery.index') }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-200 px-4 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    Kembali
                </a>

                @can('update', $album)
                    <a href="{{ route('admin.gallery.edit', $album) }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl bg-forest px-4 text-sm font-bold text-white transition hover:bg-[#1d6043]">
                        Edit Album
                    </a>
                @endcan
            </div>
        </div>
    </div>

    @if (session('status'))
        <div role="status" class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
            {{ session('status') }}
        </div>
    @endif

    {{-- INFORMASI ALBUM --}}
    <section class="mb-6 rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-7">

        <div class="grid grid-cols-1 gap-7 lg:grid-cols-[minmax(0,1fr)_18rem]">

            {{-- Informasi utama --}}
            <div class="min-w-0">
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <span class="rounded-full px-3 py-1.5 text-xs font-bold {{ $statusClass }}">
                        {{ $statusLabel }}
                    </span>

                    <span class="text-xs text-slate-400">
                        {{ $album->photos->count() }} foto dokumentasi
                    </span>
                </div>

                <h3 class="break-words font-display text-xl font-extrabold leading-snug text-forest sm:text-2xl">
                    {{ $album->title }}
                </h3>

                <p class="mt-2 break-all text-xs text-slate-400">
                    {{ $album->slug }}
                </p>

                <div class="mt-6 border-t border-slate-100 pt-5">
                    <h4 class="mb-2 text-sm font-bold text-forest">Deskripsi Album</h4>

                    <p class="whitespace-pre-line break-words text-sm leading-7 text-slate-600">
                        {{ $album->description ?: 'Belum ada deskripsi album.' }}
                    </p>
                </div>
            </div>

            {{-- Informasi tambahan --}}
            <aside class="min-w-0 rounded-xl border border-[#e8eee9] bg-[#f6f9f6] p-5">
                <h4 class="border-b border-[#e2eae3] pb-3 text-xs font-extrabold uppercase tracking-wider text-forest">
                    Informasi Album
                </h4>

                <dl class="mt-4 space-y-4">
                    <div>
                        <dt class="text-xs text-slate-400">Pembuat</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-700">
                            {{ $album->user?->name ?? '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-slate-400">Unit Organisasi</dt>
                        <dd class="mt-1 break-words text-sm font-semibold text-slate-700">
                            {{ $album->organizationalUnit?->name ?? '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-slate-400">Tanggal Dibuat</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-700">
                            {{ $album->created_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-slate-400">Tanggal Publikasi</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-700">
                            {{ $album->published_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '—' }}
                        </dd>
                    </div>
                </dl>
            </aside>

        </div>
    </section>

    {{-- FOTO DOKUMENTASI --}}
    <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-7">

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-display text-lg font-extrabold text-forest">
                    Foto Dokumentasi
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    Seluruh foto yang tersimpan dalam album ini.
                </p>
            </div>

            <span class="rounded-lg bg-[#edf5ef] px-3 py-2 text-xs font-bold text-forest">
                {{ $album->photos->count() }} Foto
            </span>
        </div>

        @if ($album->photos->isEmpty())
            <div class="rounded-xl border border-dashed border-[#cbdccf] bg-[#fafcfa] px-5 py-12 text-center">
                <h4 class="font-bold text-forest">Belum ada foto</h4>
                <p class="mt-2 text-sm text-slate-500">
                    Album ini belum memiliki foto dokumentasi.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">

                @foreach ($album->photos as $photo)
                    <article class="min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white transition hover:-translate-y-0.5 hover:shadow-md">

                        @if (\Illuminate\Support\Facades\Storage::disk('public')->exists($photo->image_path))
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo->image_path) }}"
                                target="_blank" rel="noopener noreferrer"
                                class="block overflow-hidden bg-slate-100">
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo->image_path) }}"
                                    alt="{{ $photo->caption ?: 'Foto dokumentasi '.$loop->iteration }}"
                                    class="aspect-[4/3] w-full object-cover"
                                    loading="lazy">
                            </a>
                        @else
                            <div class="flex aspect-[4/3] items-center justify-center bg-slate-100 text-sm text-slate-400">
                                File foto tidak ditemukan
                            </div>
                        @endif

                        <div class="p-4">
                            <p class="text-xs font-bold text-leaf">
                                FOTO {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                            </p>

                            <p class="mt-2 min-h-10 break-words text-sm leading-5 text-slate-600">
                                {{ $photo->caption ?: 'Belum ada caption.' }}
                            </p>

                            @can('update', $album)
                                <form method="POST"
                                    action="{{ route('admin.gallery.photos.destroy', [$album, $photo]) }}"
                                    class="mt-3"
                                    onsubmit="return confirm('Yakin ingin menghapus foto ini? File foto juga akan dihapus.');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                        class="w-full rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-700 transition hover:bg-red-50">
                                        Hapus Foto
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </article>
                @endforeach

            </div>
        @endif

    </section>

</x-admin.panel-layout>
@endsection
