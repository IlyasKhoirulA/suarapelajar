@extends('layouts.admin')

@section('title', $pageTitle.' — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    <div class="mx-auto max-w-6xl">
        <nav aria-label="Breadcrumb halaman" class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.dashboard') }}" class="transition hover:text-leaf focus:outline-none focus:underline">Dashboard</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('admin.events.index') }}" class="transition hover:text-leaf focus:outline-none focus:underline">Manajemen Agenda</a>
            <span aria-hidden="true">/</span>
            <span class="font-bold text-leaf" aria-current="page">{{ $pageTitle }}</span>
        </nav>

        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">Ruang kegiatan</p>
                <h2 class="mt-2 font-display text-2xl font-extrabold tracking-[-.035em] text-forest sm:text-3xl">{{ $pageTitle }}</h2>
                <p class="mt-2 text-sm text-slate-500">Kelola informasi kegiatan dan agenda organisasi.</p>
            </div>
            <a href="{{ route('admin.events.index') }}" class="inline-flex min-h-10 items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-leaf sm:self-auto">← Kembali ke daftar</a>
        </div>

        @if (session('status'))
            <div role="status" class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-bold">Periksa kembali isian agenda.</p>
                <p class="mt-1">Ada bagian yang perlu diperbaiki sebelum agenda dapat disimpan.</p>
            </div>
        @endif

        @php
            $currentStatus = $event->status instanceof App\Enums\EventStatus
                ? $event->status->value
                : $event->status;

            $selectedStatus = old('status', $currentStatus ?: App\Enums\EventStatus::Draft->value);
        @endphp

        <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" data-event-form class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif

            <div class="min-w-0 space-y-5">
                <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-7">
                    <div class="mb-5 flex items-center gap-3 border-b border-[#edf1ed] pb-4">
                        <span class="grid size-9 place-items-center rounded-xl bg-[#e9f2ec] text-leaf"><x-admin.icon name="news" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-display text-base font-extrabold text-forest">Informasi agenda</h3>
                            <p class="mt-0.5 text-xs text-slate-400">Tuliskan informasi utama kegiatan.</p>
                        </div>
                    </div>

                    <div>
                        <label for="title" class="mb-1.5 block text-sm font-bold text-slate-700">Nama kegiatan <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="title" name="title" type="text" required maxlength="255" value="{{ old('title', $event->title) }}" placeholder="Contoh: Rapat Kerja Cabang IPNU Kabupaten Bandung Barat" class="min-h-12 w-full rounded-xl border border-slate-200 px-4 text-base font-semibold text-slate-800 outline-none transition placeholder:font-normal placeholder:text-slate-300 focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="title-help title-error">
                        <p id="title-help" class="mt-1.5 text-xs text-slate-400">Slug dibuat otomatis dari nama kegiatan.</p>
                        @error('title')<p id="title-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-5">
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <label for="excerpt" class="text-sm font-bold text-slate-700">Ringkasan kegiatan</label>
                            <span class="text-[11px] text-slate-400"><span data-excerpt-count>{{ mb_strlen((string) old('excerpt', $event->excerpt)) }}</span> karakter</span>
                        </div>
                        <textarea id="excerpt" name="excerpt" rows="3" data-excerpt maxlength="16000" placeholder="Tuliskan gambaran singkat kegiatan..." class="w-full resize-y rounded-xl border border-slate-200 px-4 py-3 text-sm leading-6 outline-none transition placeholder:text-slate-300 focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="excerpt-help excerpt-error">{{ old('excerpt', $event->excerpt) }}</textarea>
                        <p id="excerpt-help" class="mt-1.5 text-xs text-slate-400">Ringkasan membantu pengunjung memahami kegiatan.</p>
                        @error('excerpt')<p id="excerpt-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-5">
                        <label for="content" class="mb-1.5 block text-sm font-bold text-slate-700">Deskripsi kegiatan <span class="text-red-600" aria-hidden="true">*</span></label>
                        <div class="overflow-hidden rounded-xl border border-slate-200 focus-within:border-leaf focus-within:ring-2 focus-within:ring-leaf/15">
                            <div data-editor-toolbar aria-label="Pemformatan deskripsi kegiatan" class="news-editor-toolbar flex flex-wrap items-center gap-1 border-b border-slate-200 bg-[#f8faf8] p-2">
                                <select class="ql-header" aria-label="Gaya paragraf">
                                    <option selected></option>
                                    <option value="2">Judul 2</option>
                                    <option value="3">Judul 3</option>
                                </select>
                                <span class="mx-1 h-6 border-l border-slate-200" aria-hidden="true"></span>
                                <button type="button" class="ql-bold" aria-label="Tebal"></button>
                                <button type="button" class="ql-italic" aria-label="Miring"></button>
                                <button type="button" class="ql-underline" aria-label="Garis bawah"></button>
                                <span class="mx-1 h-6 border-l border-slate-200" aria-hidden="true"></span>
                                <button type="button" class="ql-list" value="ordered" aria-label="Daftar bernomor"></button>
                                <button type="button" class="ql-list" value="bullet" aria-label="Daftar berpoin"></button>
                                <button type="button" class="ql-blockquote" aria-label="Kutipan"></button>
                                <button type="button" class="ql-link" aria-label="Tambahkan tautan"></button>
                                <span class="mx-1 h-6 border-l border-slate-200" aria-hidden="true"></span>
                                <button type="button" class="ql-undo" aria-label="Urungkan">↶</button>
                                <button type="button" class="ql-redo" aria-label="Ulangi">↷</button>
                            </div>

                            <textarea id="content" name="content" data-event-content rows="12" required class="block min-h-[22rem] w-full resize-y border-0 px-4 py-3 text-sm leading-7 outline-none focus:ring-0" aria-describedby="content-help content-error">{{ old('content', $event->content) }}</textarea>
                            <div data-event-editor class="news-editor-content hidden min-h-[22rem] bg-white" aria-label="Deskripsi kegiatan berformat rich text">{!! $editorContent !!}</div>
                        </div>
                        <p id="content-help" class="mt-1.5 text-xs text-slate-400">Jelaskan tujuan, rangkaian, peserta, dan informasi penting kegiatan.</p>
                        @error('content')<p id="content-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>
                </section>

                <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-7">
                    <div class="mb-5 flex items-center gap-3 border-b border-[#edf1ed] pb-4">
                        <span class="grid size-9 place-items-center rounded-xl bg-[#f7f1e3] text-[#9c762b]"><x-admin.icon name="spark" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-display text-base font-extrabold text-forest">Waktu dan tempat</h3>
                            <p class="mt-0.5 text-xs text-slate-400">Tentukan jadwal dan lokasi pelaksanaan.</p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="start_at" class="mb-1.5 block text-sm font-bold text-slate-700">Tanggal dan waktu mulai <span class="text-red-600" aria-hidden="true">*</span></label>
                            <input id="start_at" name="start_at" type="datetime-local" required value="{{ old('start_at', $startAtValue) }}" class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="start-error">
                            @error('start_at')<p id="start-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="end_at" class="mb-1.5 block text-sm font-bold text-slate-700">Tanggal dan waktu selesai</label>
                            <input id="end_at" name="end_at" type="datetime-local" value="{{ old('end_at', $endAtValue) }}" class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="end-help end-error">
                            <p id="end-help" class="mt-1.5 text-xs text-slate-400">Opsional. Isi jika kegiatan memiliki waktu selesai atau berlangsung beberapa hari.</p>
                            @error('end_at')<p id="end-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="location" class="mb-1.5 block text-sm font-bold text-slate-700">Lokasi kegiatan</label>
                        <input id="location" name="location" type="text" maxlength="255" value="{{ old('location', $event->location) }}" placeholder="Contoh: Aula PC IPNU Kabupaten Bandung Barat" class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="location-error">
                        @error('location')<p id="location-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-4">
                        <label for="organizer" class="mb-1.5 block text-sm font-bold text-slate-700">Penyelenggara</label>
                        <input id="organizer" name="organizer" type="text" maxlength="255" value="{{ old('organizer', $event->organizer) }}" placeholder="Contoh: PC IPNU Kabupaten Bandung Barat" class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="organizer-error">
                        @error('organizer')<p id="organizer-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>
                </section>
            </div>

            <aside class="space-y-5 xl:sticky xl:top-24">
                <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center gap-3 border-b border-[#edf1ed] pb-4">
                        <span class="grid size-9 place-items-center rounded-xl bg-[#f7f1e3] text-[#9c762b]"><x-admin.icon name="spark" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-display text-sm font-extrabold text-forest">Pengaturan agenda</h3>
                            <p class="mt-0.5 text-xs text-slate-400">Status dan publikasi</p>
                        </div>
                    </div>

                    <div>
                        <label for="status" class="mb-1.5 block text-xs font-bold text-slate-600">Status <span class="text-red-600" aria-hidden="true">*</span></label>
                        <select id="status" name="status" required data-event-status class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="status-help status-error">
                            <option value="draft" @selected($selectedStatus === 'draft')>Draf</option>
                            @if ($canPublish || $currentStatus === 'published')
                                <option value="published" @selected($selectedStatus === 'published')>Terbit</option>
                            @endif
                            @if ($canArchive || $currentStatus === 'archived')
                                <option value="archived" @selected($selectedStatus === 'archived')>Diarsipkan</option>
                            @endif
                        </select>
                        <p id="status-help" class="mt-1.5 text-xs leading-5 text-slate-400">Draf dan arsip tidak tampil sebagai agenda publik.</p>
                        @error('status')<p id="status-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div data-publication-fields @if ($selectedStatus !== 'published') hidden @endif class="mt-4 rounded-xl border border-[#eadfbf] bg-[#fcfaf4] p-3.5">
                        @if ($canPublish)
                            <label for="published_at" class="mb-1.5 block text-xs font-bold text-slate-700">Tanggal dan waktu terbit</label>
                            <input id="published_at" name="published_at" data-published-at type="datetime-local" value="{{ $publishedAtValue }}" class="min-h-11 w-full rounded-lg border border-[#e3d8b8] bg-white px-3 text-sm outline-none transition focus:border-[#b7974c] focus:ring-2 focus:ring-[#caa65a]/20" aria-describedby="published-help published-error">
                            <p id="published-help" class="mt-1.5 text-[11px] leading-5 text-slate-500">Pilih waktu sekarang untuk terbit langsung atau waktu mendatang untuk menjadwalkan.</p>
                            @error('published_at')<p id="published-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        @else
                            <p class="text-xs font-bold text-slate-700">Tanggal dan waktu terbit</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $event->published_at?->locale('id')->translatedFormat('d F Y, H:i') ?? 'Belum ditetapkan' }}</p>
                            <p class="mt-1.5 text-[11px] leading-5 text-slate-500">Perubahan jadwal memerlukan izin publikasi. Tanggal saat ini akan dipertahankan.</p>
                        @endif
                    </div>
                </section>

                <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center gap-3 border-b border-[#edf1ed] pb-4">
                        <span class="grid size-9 place-items-center rounded-xl bg-[#edf5ef] text-leaf"><x-admin.icon name="gallery" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-display text-sm font-extrabold text-forest">Gambar utama</h3>
                            <p class="mt-0.5 text-xs text-slate-400">Pilih visual untuk agenda</p>
                        </div>
                    </div>

                    <div data-image-preview class="mb-3 overflow-hidden rounded-xl border border-dashed border-[#d7e2d9] bg-[#f8faf8]">
                        @if ($event->featured_image_path && Illuminate\Support\Facades\Storage::disk('public')->exists($event->featured_image_path))
                            <img data-image-preview-img src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($event->featured_image_path) }}" alt="Gambar saat ini untuk {{ $event->title }}" class="aspect-[16/10] w-full object-cover">
                            <div data-image-placeholder hidden class="aspect-[16/10] flex-col items-center justify-center gap-2 text-slate-400"><x-admin.icon name="gallery" class="h-8 w-8" /><span class="text-xs">Belum ada gambar dipilih</span></div>
                        @else
                            <img data-image-preview-img src="" alt="Pratinjau gambar agenda" class="hidden aspect-[16/10] w-full object-cover">
                            <div data-image-placeholder class="flex aspect-[16/10] flex-col items-center justify-center gap-2 text-slate-400"><x-admin.icon name="gallery" class="h-8 w-8" /><span class="text-xs">{{ $event->featured_image_path ? 'File gambar belum tersedia' : 'Pratinjau gambar akan tampil di sini' }}</span></div>
                        @endif
                    </div>

                    <input id="featured_image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp" data-event-image class="block w-full text-xs text-slate-500 file:mr-2 file:min-h-10 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#e9f2ec] file:px-3 file:font-bold file:text-forest hover:file:bg-[#dceadd]" aria-describedby="image-help image-error">
                    <p id="image-help" class="mt-2 text-[11px] leading-5 text-slate-400">JPG, PNG, atau WebP · Maksimal 5 MB. Gambar lama tetap digunakan jika tidak memilih pengganti.</p>
                    @error('featured_image')<p id="image-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                </section>

                @if ($event->exists)
                    <div class="rounded-xl border border-[#e5ebe6] bg-[#f8faf8] px-4 py-3 text-xs text-slate-600">
                        <p>Unit: <span class="font-bold text-forest">{{ $event->organizationalUnit?->name }}</span></p>
                        <p class="mt-1.5">Slug: <code class="font-semibold text-forest">{{ $event->slug }}</code></p>
                    </div>
                @endif

                <div class="flex flex-col-reverse gap-2 sm:flex-row xl:flex-col">
                    <a href="{{ route('admin.events.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-leaf">Batal</a>
                    <button type="submit" data-event-submit class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-forest px-4 text-sm font-bold text-white shadow-sm transition hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf focus:ring-offset-2">
                        <span data-submit-label>{{ $selectedStatus === 'draft' ? 'Simpan Draf' : 'Simpan Agenda' }}</span>
                        <span data-submit-spinner class="hidden size-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                    </button>
                </div>
            </aside>
        </form>
    </div>
</x-admin.panel-layout>
@endsection
