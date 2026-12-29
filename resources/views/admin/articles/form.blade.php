@extends('layouts.admin')

@section('title', $pageTitle.' — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    <div class="mx-auto max-w-6xl">
        <nav aria-label="Breadcrumb halaman" class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.dashboard') }}" class="transition hover:text-leaf focus:outline-none focus:underline">Dashboard</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('admin.articles.index') }}" class="transition hover:text-leaf focus:outline-none focus:underline">Manajemen Artikel</a>
            <span aria-hidden="true">/</span>
            <span class="font-bold text-leaf" aria-current="page">{{ $pageTitle }}</span>
        </nav>

        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">Ruang redaksi</p>
                <h2 class="mt-2 font-display text-2xl font-extrabold tracking-[-.035em] text-forest sm:text-3xl">{{ $pageTitle }}</h2>
                <p class="mt-2 text-sm text-slate-500">Susun gagasan dan informasi yang bermanfaat bagi pelajar.</p>
            </div>
            <a href="{{ route('admin.articles.index') }}" class="inline-flex min-h-10 items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-leaf sm:self-auto">&larr; Kembali ke daftar</a>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-bold">Periksa kembali isian artikel.</p>
                <p class="mt-1">Ada bagian yang perlu diperbaiki sebelum artikel dapat disimpan.</p>
            </div>
        @endif

        <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" data-article-form class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
            @csrf
            @if ($method !== 'POST') @method($method) @endif

            <div class="min-w-0 space-y-5">
                <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-7">
                    <div class="mb-5 flex items-center gap-3 border-b border-[#edf1ed] pb-4">
                        <span class="grid size-9 place-items-center rounded-xl bg-[#e9f2ec] text-leaf"><x-admin.icon name="articles" class="h-5 w-5" /></span>
                        <div><h3 class="font-display text-base font-extrabold text-forest">Isi artikel</h3><p class="mt-0.5 text-xs text-slate-400">Mulai dengan judul dan susun isi dengan rapi.</p></div>
                    </div>

                    <div>
                        <label for="title" class="mb-1.5 block text-sm font-bold text-slate-700">Judul artikel <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="title" name="title" type="text" required maxlength="255" value="{{ old('title', $article->title) }}" placeholder="Tulis judul artikel" class="min-h-12 w-full rounded-xl border border-slate-200 px-4 text-base font-semibold text-slate-800 outline-none transition placeholder:font-normal placeholder:text-slate-300 focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="title-help title-error">
                        <p id="title-help" class="mt-1.5 text-xs text-slate-400">Slug dibuat otomatis saat artikel pertama disimpan.</p>
                        @error('title')<p id="title-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>

                    @if ($article->exists && ! $article->has_been_published)
                        <div class="mt-5">
                            <label for="slug" class="mb-1.5 block text-sm font-bold text-slate-700">Slug</label>
                            <input id="slug" name="slug" type="text" maxlength="255" value="{{ old('slug', $article->slug) }}" class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="slug-help slug-error">
                            <p id="slug-help" class="mt-1.5 text-xs text-slate-400">Slug hanya berubah jika Anda mengubah isian ini. Slug unik secara global.</p>
                            @error('slug')<p id="slug-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                    @elseif ($article->exists)
                        <div class="mt-5 rounded-xl border border-[#e5ebe6] bg-[#f8faf8] px-4 py-3 text-xs text-slate-600">
                            Slug permanen: <code class="font-semibold text-forest">{{ $article->slug }}</code>
                        </div>
                    @endif

                    <div class="mt-5">
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <label for="excerpt" class="text-sm font-bold text-slate-700">Ringkasan</label>
                            <span class="text-[11px] text-slate-400"><span data-article-excerpt-count>{{ mb_strlen((string) old('excerpt', $article->excerpt)) }}</span> karakter</span>
                        </div>
                        <textarea id="excerpt" name="excerpt" rows="3" data-article-excerpt maxlength="16000" placeholder="Tulis ringkasan artikel..." class="w-full resize-y rounded-xl border border-slate-200 px-4 py-3 text-sm leading-6 outline-none transition placeholder:text-slate-300 focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="excerpt-error">{{ old('excerpt', $article->excerpt) }}</textarea>
                        @error('excerpt')<p id="excerpt-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-5">
                        <label id="content-label" for="content" class="mb-1.5 block text-sm font-bold text-slate-700">Isi artikel <span class="text-red-600" aria-hidden="true">*</span></label>
                        <div class="overflow-hidden rounded-xl border border-slate-200 focus-within:border-leaf focus-within:ring-2 focus-within:ring-leaf/15">
                            <div data-article-editor-toolbar aria-label="Pemformatan isi artikel" class="news-editor-toolbar flex flex-wrap items-center gap-1 border-b border-slate-200 bg-[#f8faf8] p-2">
                                <select class="ql-header" aria-label="Gaya paragraf"><option selected></option><option value="2">Judul 2</option><option value="3">Judul 3</option></select>
                                <span class="mx-1 h-6 border-l border-slate-200" aria-hidden="true"></span>
                                <button type="button" class="ql-bold" aria-label="Tebal"></button>
                                <button type="button" class="ql-italic" aria-label="Miring"></button>
                                <button type="button" class="ql-underline" aria-label="Garis bawah"></button>
                                <span class="mx-1 h-6 border-l border-slate-200" aria-hidden="true"></span>
                                <button type="button" class="ql-list" value="ordered" aria-label="Daftar bernomor"></button>
                                <button type="button" class="ql-list" value="bullet" aria-label="Daftar berpoin"></button>
                                <button type="button" class="ql-blockquote" aria-label="Kutipan"></button>
                                <button type="button" class="ql-link" aria-label="Tambahkan tautan"></button>
                            </div>
                            <textarea id="content" name="content" data-article-content rows="12" required class="block min-h-[22rem] w-full resize-y border-0 px-4 py-3 text-sm leading-7 outline-none focus:ring-0" aria-describedby="content-error">{{ old('content', $article->content) }}</textarea>
                            <div data-article-editor class="news-editor-content hidden min-h-[22rem] bg-white" aria-label="Isi artikel berformat rich text">{!! $editorContent !!}</div>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-400">Isi artikel disanitasi sebelum disimpan dan ditampilkan.</p>
                        @error('content')<p id="content-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>
                </section>
            </div>

            <aside class="space-y-5 xl:sticky xl:top-24">
                <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center gap-3 border-b border-[#edf1ed] pb-4">
                        <span class="grid size-9 place-items-center rounded-xl bg-[#f7f1e3] text-[#9c762b]"><x-admin.icon name="spark" class="h-5 w-5" /></span>
                        <div><h3 class="font-display text-sm font-extrabold text-forest">Pengaturan artikel</h3><p class="mt-0.5 text-xs text-slate-400">Klasifikasi, status, dan publikasi</p></div>
                    </div>

                    @if ($canChooseUnit)
                        <div class="mb-4">
                            <label for="organizational_unit_id" class="mb-1.5 block text-xs font-bold text-slate-600">Unit artikel <span class="text-red-600" aria-hidden="true">*</span></label>
                            <select id="organizational_unit_id" name="organizational_unit_id" required class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="unit-error">
                                <option value="">Pilih unit aktif</option>
                                @foreach ($units as $optionUnit)
                                    <option value="{{ $optionUnit->id }}" @selected((string) old('organizational_unit_id', $unit->id) === (string) $optionUnit->id)>{{ $optionUnit->name }} ({{ strtoupper($optionUnit->type) }})</option>
                                @endforeach
                            </select>
                            @error('organizational_unit_id')<p id="unit-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                    @else
                        <div class="mb-4 rounded-xl border border-[#e5ebe6] bg-[#f8faf8] px-3 py-2.5 text-xs text-slate-600">Unit: <span class="font-bold text-forest">{{ $unit->name }}</span></div>
                    @endif

                    <div>
                        <label for="article_category_id" class="mb-1.5 block text-xs font-bold text-slate-600">Kategori</label>
                        <select id="article_category_id" name="article_category_id" class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="category-error">
                            <option value="">Tanpa kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('article_category_id', $article->article_category_id) === (string) $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (Nonaktif — relasi lama)' }}</option>
                            @endforeach
                        </select>
                        @error('article_category_id')<p id="category-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-4">
                        <label for="article_type_id" class="mb-1.5 block text-xs font-bold text-slate-600">Jenis artikel</label>
                        <select id="article_type_id" name="article_type_id" class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="type-error">
                            <option value="">Tanpa jenis</option>
                            @foreach ($types as $type)
                                <option value="{{ $type->id }}" @selected((string) old('article_type_id', $article->article_type_id) === (string) $type->id)>{{ $type->name }}{{ $type->is_active ? '' : ' (Nonaktif — relasi lama)' }}</option>
                            @endforeach
                        </select>
                        @error('article_type_id')<p id="type-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-4">
                        <label for="status" class="mb-1.5 block text-xs font-bold text-slate-600">Status <span class="text-red-600" aria-hidden="true">*</span></label>
                        <select id="status" name="status" required data-article-status class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="status-error">
                            <option value="draft" @selected(old('status', $currentStatus) === 'draft')>Draf</option>
                            @if ($canPublish || $currentStatus === 'published')
                                <option value="published" @selected(old('status', $currentStatus) === 'published')>Terbit</option>
                            @endif
                            @if ($canArchive || $currentStatus === 'archived')
                                <option value="archived" @selected(old('status', $currentStatus) === 'archived')>Diarsipkan</option>
                            @endif
                        </select>
                        @error('status')<p id="status-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>

                    <div data-article-publication-fields @if (old('status', $currentStatus) !== 'published') hidden @endif class="mt-4 rounded-xl border border-[#eadfbf] bg-[#fcfaf4] p-3.5">
                        @if ($canPublish)
                            <label for="published_at" class="mb-1.5 block text-xs font-bold text-slate-700">Tanggal dan waktu terbit</label>
                            <input id="published_at" name="published_at" data-article-published-at type="datetime-local" value="{{ $publishedAtValue }}" class="min-h-11 w-full rounded-lg border border-[#e3d8b8] bg-white px-3 text-sm outline-none focus:border-[#b7974c] focus:ring-2 focus:ring-[#caa65a]/20" aria-describedby="publication-help publication-error">
                            <p id="publication-help" class="mt-1.5 text-[11px] leading-5 text-slate-500">Waktu mendatang menjadwalkan artikel. Artikel hanya tampil saat waktu publikasinya tiba.</p>
                            @error('published_at')<p id="publication-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        @else
                            <p class="text-xs font-bold text-slate-700">Tanggal dan waktu terbit</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $article->published_at?->locale('id')->translatedFormat('d F Y, H:i') ?? 'Belum ditetapkan' }}</p>
                            <p class="mt-1.5 text-[11px] leading-5 text-slate-500">Perubahan publikasi membutuhkan izin content.publish.</p>
                        @endif
                    </div>

                    <div class="mt-4">
                        <label for="author_name" class="mb-1.5 block text-xs font-bold text-slate-600">Nama penulis</label>
                        <input id="author_name" name="author_name" type="text" maxlength="255" value="{{ old('author_name', $article->author_name) }}" placeholder="Nama yang ditampilkan" class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="author-error">
                        @error('author_name')<p id="author-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>
                </section>

                <section class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center gap-3 border-b border-[#edf1ed] pb-4">
                        <span class="grid size-9 place-items-center rounded-xl bg-[#edf5ef] text-leaf"><x-admin.icon name="gallery" class="h-5 w-5" /></span>
                        <div><h3 class="font-display text-sm font-extrabold text-forest">Gambar unggulan</h3><p class="mt-0.5 text-xs text-slate-400">Pilih visual untuk artikel</p></div>
                    </div>
                    <div class="mb-3 overflow-hidden rounded-xl border border-dashed border-[#d7e2d9] bg-[#f8faf8]">
                        @if ($article->featured_image_path && Illuminate\Support\Facades\Storage::disk('public')->exists($article->featured_image_path))
                            <img data-article-image-preview src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($article->featured_image_path) }}" alt="Gambar saat ini untuk {{ $article->title }}" class="aspect-[16/10] w-full object-cover">
                            <div data-article-image-placeholder hidden class="aspect-[16/10] flex-col items-center justify-center gap-2 text-slate-400"><x-admin.icon name="gallery" class="h-8 w-8" /><span class="text-xs">Belum ada gambar dipilih</span></div>
                        @else
                            <img data-article-image-preview src="" alt="Pratinjau gambar artikel" class="hidden aspect-[16/10] w-full object-cover">
                            <div data-article-image-placeholder class="flex aspect-[16/10] flex-col items-center justify-center gap-2 text-slate-400"><x-admin.icon name="gallery" class="h-8 w-8" /><span class="text-xs">{{ $article->featured_image_path ? 'File gambar belum tersedia' : 'Pratinjau gambar akan tampil di sini' }}</span></div>
                        @endif
                    </div>
                    <input id="featured_image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp" data-article-image class="block w-full text-xs text-slate-500 file:mr-2 file:min-h-10 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#e9f2ec] file:px-3 file:font-bold file:text-forest hover:file:bg-[#dceadd]" aria-describedby="image-help image-error">
                    <p id="image-help" class="mt-2 text-[11px] leading-5 text-slate-400">JPG, PNG, atau WebP · Maksimal 5 MB. Gambar lama tetap tersimpan jika tidak memilih pengganti.</p>
                    @error('featured_image')<p id="image-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                </section>

                @if ($article->exists)
                    <div class="rounded-xl border border-[#e5ebe6] bg-[#f8faf8] px-4 py-3 text-xs text-slate-600">
                        <p>Unit: <span class="font-bold text-forest">{{ $unit->name }}</span></p>
                        <p class="mt-1.5">Slug: <code class="font-semibold text-forest">{{ $article->slug }}</code></p>
                    </div>
                @endif

                <div class="flex flex-col-reverse gap-2 sm:flex-row xl:flex-col">
                    <a href="{{ route('admin.articles.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-leaf">Batal</a>
                    <button type="submit" data-article-submit class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-forest px-4 text-sm font-bold text-white shadow-sm transition hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf focus:ring-offset-2">
                        <span data-article-submit-label>{{ old('status', $currentStatus) === 'draft' ? 'Simpan Draf' : 'Simpan Artikel' }}</span>
                        <span data-article-submit-spinner class="hidden size-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                    </button>
                </div>
            </aside>
        </form>
    </div>
</x-admin.panel-layout>
@endsection
