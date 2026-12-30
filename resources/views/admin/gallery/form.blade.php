@extends('layouts.admin')

@section('title', $pageTitle . ' — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">

    <div class="mb-6">
        <nav class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-leaf">Dashboard</a>
            <span>/</span>
            <a href="{{ route('admin.gallery.index') }}" class="hover:text-leaf">Galeri</a>
            <span>/</span>
            <span class="font-bold text-leaf">{{ $pageTitle }}</span>
        </nav>

        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">Dokumentasi kegiatan</p>
        <h2 class="mt-2 font-display text-2xl font-extrabold text-forest sm:text-3xl">
            {{ $pageTitle }}
        </h2>
        <p class="mt-2 text-sm text-slate-500">
            Kelola informasi album, foto dokumentasi, caption, dan urutan foto.
        </p>
    </div>

    @if (session('status'))
        <div role="status" class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-bold">Ada beberapa data yang perlu diperbaiki:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        @if ($method !== 'POST')
            @method($method)
        @endif

        {{-- INFORMASI ALBUM --}}
        <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-7">
            <div class="mb-6 border-b border-slate-100 pb-4">
                <h3 class="font-display text-lg font-extrabold text-forest">Informasi Album</h3>
                <p class="mt-1 text-sm text-slate-500">Informasi dasar dokumentasi kegiatan.</p>
            </div>

            <div class="space-y-5">
                <div>
                    <label for="title" class="mb-2 block text-sm font-bold text-slate-700">
                        Judul Album <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        required
                        maxlength="255"
                        value="{{ old('title', $album->title ?? '') }}"
                        placeholder="Contoh: Konferensi Cabang IPNU Kabupaten Bandung Barat"
                        class="min-h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15"
                    >
                    @error('title')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="mb-2 block text-sm font-bold text-slate-700">
                        Deskripsi Album
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                        maxlength="10000"
                        placeholder="Tuliskan keterangan singkat mengenai kegiatan..."
                        class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15"
                    >{{ old('description', $album->description ?? '') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="status" class="mb-2 block text-sm font-bold text-slate-700">
                        Status Album <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="status"
                        name="status"
                        required
                        class="min-h-12 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15"
                    >
                        <option value="draft" @selected(old('status', $album->status?->value ?? 'draft') === 'draft')>
                            Draf
                        </option>

                        @if ($canPublish)
                            <option value="published" @selected(old('status', $album->status?->value ?? 'draft') === 'published')>
                                Terbit
                            </option>
                        @endif

                        @if ($canArchive)
                            <option value="archived" @selected(old('status', $album->status?->value ?? 'draft') === 'archived')>
                                Diarsipkan
                            </option>
                        @endif
                    </select>
                    @error('status')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- FOTO YANG SUDAH TERSIMPAN --}}
        @if ($album->exists && $album->photos->isNotEmpty())
            <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-7">
                <div class="mb-5 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="font-display text-lg font-extrabold text-forest">Foto Tersimpan</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Atur caption dan urutan tampilan setiap foto.
                        </p>
                    </div>

                    <span class="inline-flex w-fit rounded-lg bg-[#edf5ef] px-3 py-2 text-xs font-bold text-forest">
                        {{ $album->photos->count() }} Foto
                    </span>
                </div>

                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($album->photos as $photo)
                        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <img
                                src="{{ Storage::disk('public')->url($photo->image_path) }}"
                                alt="{{ $photo->caption ?: 'Foto dokumentasi album' }}"
                                class="aspect-[4/3] w-full bg-slate-100 object-cover"
                                loading="lazy"
                            >

                            <div class="space-y-4 p-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-extrabold uppercase tracking-wide text-leaf">
                                        Foto {{ sprintf('%02d', $loop->iteration) }}
                                    </span>
                                    <span class="text-[11px] text-slate-400">
                                        ID: {{ $photo->id }}
                                    </span>
                                </div>

                                <div>
                                    <label
                                        for="caption-{{ $photo->id }}"
                                        class="mb-2 block text-xs font-bold text-slate-700"
                                    >
                                        Caption Foto
                                    </label>

                                    <input
                                        id="caption-{{ $photo->id }}"
                                        type="text"
                                        name="existing_photos[{{ $photo->id }}][caption]"
                                        value="{{ old('existing_photos.'.$photo->id.'.caption', $photo->caption) }}"
                                        maxlength="255"
                                        placeholder="Tuliskan keterangan foto..."
                                        class="min-h-10 w-full rounded-lg border border-slate-200 px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15"
                                    >
                                </div>

                                <div>
                                    <label
                                        for="sort-{{ $photo->id }}"
                                        class="mb-2 block text-xs font-bold text-slate-700"
                                    >
                                        Urutan Foto
                                    </label>

                                    <input
                                        id="sort-{{ $photo->id }}"
                                        type="number"
                                        name="existing_photos[{{ $photo->id }}][sort_order]"
                                        value="{{ old('existing_photos.'.$photo->id.'.sort_order', $photo->sort_order) }}"
                                        min="0"
                                        max="9999"
                                        class="min-h-10 w-full rounded-lg border border-slate-200 px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15"
                                    >
                                </div>

                                <a
                                    href="{{ route('admin.gallery.show', $album) }}"
                                    class="inline-flex text-xs font-bold text-slate-500 transition hover:text-leaf"
                                >
                                    Lihat di detail album →
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-5 rounded-xl bg-[#f5f8f5] p-4 text-xs leading-5 text-slate-600">
                    <p class="font-bold text-forest">Petunjuk pengaturan foto</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        <li>Caption dapat dikosongkan jika tidak diperlukan.</li>
                        <li>Angka urutan terkecil akan ditampilkan lebih dahulu.</li>
                        <li>Gunakan angka berbeda agar urutan foto lebih mudah dikelola.</li>
                        <li>Untuk menghapus foto, gunakan tombol Hapus Foto di halaman Detail Album.</li>
                    </ul>
                </div>
            </section>
        @endif

        {{-- UPLOAD FOTO BARU --}}
        <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-7">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h3 class="font-display text-lg font-extrabold text-forest">
                    {{ $album->exists ? 'Tambah Foto Dokumentasi' : 'Foto Dokumentasi' }}
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    Pilih maksimal 20 foto dalam satu kali upload. Format JPG, JPEG, PNG, atau WEBP. Maksimal 5 MB per foto.
                </p>
            </div>

            <div>
                <label for="photos" class="mb-2 block text-sm font-bold text-slate-700">
                    Pilih Foto
                </label>

                <input
                    id="photos"
                    name="photos[]"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    multiple
                    class="block w-full rounded-xl border border-dashed border-[#b9d1bf] bg-[#f8fbf8] p-4 text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-forest file:px-4 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-[#1d6043]"
                >

                @error('photos')
                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror

                @error('photos.*')
                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror

                <div id="photo-preview" class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"></div>
            </div>

            <div class="mt-6 rounded-xl bg-[#f5f8f5] p-4">
                <p class="text-xs font-bold text-forest">Petunjuk upload</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-xs leading-5 text-slate-500">
                    <li>Foto dapat dipilih sekaligus.</li>
                    <li>Urutan foto baru mengikuti urutan file yang dipilih.</li>
                    <li>Caption foto baru dapat diatur setelah album tersimpan.</li>
                    <li>Foto yang sudah tersimpan tidak perlu diunggah ulang.</li>
                </ul>
            </div>
        </section>

        {{-- TOMBOL AKSI --}}
        <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
            <a
                href="{{ $album->exists ? route('admin.gallery.show', $album) : route('admin.gallery.index') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-600 transition hover:bg-slate-50"
            >
                Batal
            </a>

            <button
                type="submit"
                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-forest px-6 text-sm font-bold text-white shadow-md shadow-forest/15 transition hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf focus:ring-offset-2"
            >
                Simpan Album
            </button>
        </div>
    </form>

</x-admin.panel-layout>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('photos');
    const preview = document.getElementById('photo-preview');

    if (!input || !preview) return;

    input.addEventListener('change', function () {
        preview.innerHTML = '';

        const files = Array.from(input.files || []);

        if (files.length > 20) {
            alert('Maksimal 20 foto dalam satu kali upload.');
            input.value = '';
            return;
        }

        files.forEach(function (file) {
            if (!file.type.startsWith('image/')) return;

            const card = document.createElement('div');
            card.className = 'overflow-hidden rounded-xl border border-slate-200 bg-white';

            const image = document.createElement('img');
            image.className = 'aspect-[4/3] w-full object-cover';
            image.alt = file.name;

            const info = document.createElement('div');
            info.className = 'p-3';

            const name = document.createElement('p');
            name.className = 'truncate text-xs font-bold text-slate-700';
            name.textContent = file.name;

            const size = document.createElement('p');
            size.className = 'mt-1 text-[10px] text-slate-400';
            size.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';

            const url = URL.createObjectURL(file);
            image.src = url;
            image.onload = function () {
                URL.revokeObjectURL(url);
            };

            info.appendChild(name);
            info.appendChild(size);
            card.appendChild(image);
            card.appendChild(info);
            preview.appendChild(card);
        });
    });
});
</script>
@endsection
