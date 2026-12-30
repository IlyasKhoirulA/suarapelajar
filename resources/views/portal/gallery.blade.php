@extends('layouts.app')

@section('title', 'Galeri — SUARA PELAJAR')

@section('content')
<main id="main-content">
    <section class="border-b border-[#e8eee8] bg-[#f5f7f4]">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">
            <nav aria-label="Breadcrumb" class="mb-5 text-xs font-medium text-slate-500">
                <a href="{{ route('home') }}" class="hover:text-leaf">Beranda</a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-forest">Galeri</span>
            </nav>

            <p class="eyebrow">Momen kebersamaan</p>
            <h1 class="section-title mt-2 text-forest">Galeri kegiatan</h1>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-slate-600">
                Dokumentasi kegiatan, kebersamaan, dan perjalanan organisasi
                PC IPNU Kabupaten Bandung Barat.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">

            @forelse ($albums as $album)
                @foreach ($album->photos as $photo)
                    @php
                        $imageUrl = \Illuminate\Support\Facades\Storage::disk('public')
                            ->url($photo->image_path);

                        $photoTitle = $album->title;

                        $photoCaption = $photo->caption
                            ?: $album->description
                            ?: 'Dokumentasi kegiatan organisasi.';
                    @endphp

                    <button
                        type="button"
                        class="gallery-open group overflow-hidden rounded-xl bg-[#f5f7f4] text-left"
                        data-image="{{ $imageUrl }}"
                        data-title="{{ $photoTitle }}"
                        data-caption="{{ $photoCaption }}"
                        aria-label="Perbesar foto: {{ $photoTitle }}"
                    >
                        <span class="block overflow-hidden">
                            <img
                                src="{{ $imageUrl }}"
                                alt="{{ $photoTitle }}"
                                class="aspect-[1.15] w-full object-cover transition duration-500 group-hover:scale-105"
                                loading="lazy"
                            >
                        </span>

                        <span class="block p-3 sm:p-4">
                            <span class="block font-display text-sm font-bold text-forest">
                                {{ $photoTitle }}
                            </span>

                            <span class="mt-1 block text-xs leading-5 text-slate-500">
                                {{ $photoCaption }}
                            </span>
                        </span>
                    </button>
                @endforeach
            @empty
                <div class="col-span-full rounded-xl bg-[#f5f7f4] px-6 py-12 text-center">
                    <h2 class="font-display text-lg font-bold text-forest">
                        Dokumentasi kegiatan segera hadir
                    </h2>
                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Foto kegiatan organisasi akan ditampilkan di halaman ini
                        setelah album dipublikasikan oleh pengelola.
                    </p>
                </div>
            @endforelse

        </div>
    </section>

    <dialog
        id="gallery-lightbox"
        class="m-auto max-h-[90vh] w-[min(92vw,900px)] rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-[#07150f]/85"
    >
        <div class="relative">
            <button
                id="lightbox-close"
                type="button"
                class="absolute right-3 top-3 z-10 grid size-10 place-items-center rounded-full bg-white/90 text-xl text-forest shadow"
                aria-label="Tutup foto"
            >
                ×
            </button>

            <img
                id="lightbox-image"
                src=""
                alt=""
                class="max-h-[75vh] w-full object-contain"
            >

            <div class="p-4 sm:p-5">
                <h2
                    id="lightbox-title"
                    class="font-display text-lg font-bold text-forest"
                ></h2>

                <p
                    id="lightbox-caption"
                    class="mt-1 text-sm text-slate-600"
                ></p>
            </div>
        </div>
    </dialog>
</main>
@endsection
