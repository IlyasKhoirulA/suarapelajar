@extends('layouts.app')

@section('title', 'SUARA PELAJAR — PC IPNU KBB')

@section('content')
<main id="main-content">

    {{-- HERO --}}
    <section id="beranda" class="bg-[#f5f7f4]">
        <div class="mx-auto grid max-w-7xl gap-8 px-5 py-10 sm:px-8 sm:py-14 lg:grid-cols-[1.55fr_.8fr] lg:gap-12 lg:py-16">

            @if ($featured)
                <article class="group relative min-h-[430px] overflow-hidden rounded-2xl bg-forest sm:min-h-[510px]">

                    @if ($featured->featured_image_path)
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::url($featured->featured_image_path) }}"
                            alt="{{ $featured->title }}"
                            class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-[1.03]"
                            fetchpriority="high"
                        >
                    @else
                        <div class="absolute inset-0 bg-forest"></div>
                    @endif

                    <div class="absolute inset-0 bg-gradient-to-t from-[#0b2017]/95 via-[#0b2017]/35 to-transparent"></div>

                    <div class="absolute inset-x-0 bottom-0 p-6 sm:p-10 lg:p-12">
                        <div class="mb-5 flex items-center gap-3">
                            <span class="rounded-full bg-gold px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-[.14em] text-forest">
                                {{ $featured->category?->name ?? 'Berita' }}
                            </span>

                            <time class="text-xs font-medium text-white/80"
                                  datetime="{{ $featured->published_at->toIso8601String() }}">
                                {{ $featured->published_at->translatedFormat('d F Y') }}
                            </time>
                        </div>

                        <h1 class="max-w-3xl font-display text-3xl font-extrabold leading-[1.12] tracking-[-.045em] text-white sm:text-5xl">
                            {{ $featured->title }}
                        </h1>

                        @if ($featured->excerpt)
                            <p class="mt-4 max-w-xl text-sm leading-7 text-white/80 sm:text-base">
                                {{ $featured->excerpt }}
                            </p>
                        @endif

                        <a href="{{ route('news.show', $featured->slug) }}"
                           class="mt-7 inline-flex items-center gap-3 rounded-lg bg-white px-5 py-3 text-sm font-bold text-forest transition hover:bg-[#e8f1e9]">
                            Baca Selengkapnya <span aria-hidden="true">→</span>
                        </a>
                    </div>

                    <span class="absolute right-5 top-5 rounded-full border border-white/30 bg-black/15 px-3 py-1.5 text-[10px] font-semibold tracking-wide text-white backdrop-blur">
                        SOROTAN
                    </span>
                </article>
            @else
                <article class="flex min-h-[430px] flex-col justify-end rounded-2xl bg-forest p-8 text-white sm:min-h-[510px] sm:p-12">
                    <p class="eyebrow !text-[#e7cd8f]">SUARA PELAJAR</p>
                    <h1 class="mt-4 max-w-2xl font-display text-3xl font-extrabold leading-tight sm:text-5xl">
                        Ruang informasi, inspirasi, dan aspirasi pelajar.
                    </h1>
                    <p class="mt-4 max-w-xl text-sm leading-7 text-white/75">
                        Ikuti kabar dan gagasan terbaru dari pelajar Kabupaten Bandung Barat.
                    </p>
                </article>
            @endif

            <aside class="flex flex-col justify-between py-1">
                <div>
                    <p class="eyebrow">Suara dari pelajar</p>
                    <h2 class="mt-3 font-display text-3xl font-extrabold leading-tight tracking-[-.045em] text-forest sm:text-4xl">
                        Cerita baik layak untuk dibagikan.
                    </h2>
                    <p class="mt-4 max-w-md text-sm leading-7 text-slate-600">
                        Temukan kabar, gagasan, dan ruang berdaya dari pelajar Bandung Barat.
                    </p>
                </div>

                <div class="mt-7 divide-y divide-[#e5ebe5] border-y border-[#e5ebe5]">
                    @forelse ($sideNews as $item)
                        <a href="{{ route('news.show', $item->slug) }}" class="group flex gap-4 py-5">

                            @if ($item->featured_image_path)
                                <span class="size-[88px] shrink-0 overflow-hidden rounded-xl">
                                    <img
                                        src="{{ \Illuminate\Support\Facades\Storage::url($item->featured_image_path) }}"
                                        alt="{{ $item->title }}"
                                        class="size-full object-cover"
                                        loading="lazy"
                                    >
                                </span>
                            @else
                                <span class="size-[88px] shrink-0 rounded-xl bg-[#e9eee9]"></span>
                            @endif

                            <span class="py-1">
                                <span class="eyebrow !text-[9px]">
                                    {{ $item->category?->name ?? 'Berita' }}
                                </span>
                                <span class="mt-2 block font-display text-base font-bold leading-snug text-forest transition group-hover:text-leaf">
                                    {{ $item->title }}
                                </span>
                                <time class="mt-2 block text-[11px] text-slate-500"
                                      datetime="{{ $item->published_at->toIso8601String() }}">
                                    {{ $item->published_at->format('d/m/Y') }}
                                </time>
                            </span>
                        </a>
                    @empty
                        <p class="py-6 text-sm text-slate-500">
                            Belum ada berita lainnya.
                        </p>
                    @endforelse
                </div>

                <a href="{{ route('news.index') }}"
                   class="mt-5 inline-flex items-center gap-2 self-start text-sm font-bold text-leaf hover:text-forest">
                    Jelajahi semua berita <span aria-hidden="true">→</span>
                </a>
            </aside>
        </div>
    </section>

    {{-- BERITA TERBARU --}}
    <section id="berita" class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Kabar terkini</p>
                <h2 class="section-title mt-2 text-forest">Berita terbaru</h2>
            </div>
            <a href="{{ route('news.index') }}"
               class="inline-flex items-center gap-2 text-sm font-bold text-leaf hover:text-forest">
                Lihat Semua Berita <span aria-hidden="true">→</span>
            </a>
        </div>

        <div class="grid gap-6 md:grid-cols-3">
            @forelse ($news as $item)
                <article class="story-card overflow-hidden rounded-2xl border border-[#e9eee9] bg-white transition hover:-translate-y-1 hover:shadow-xl hover:shadow-forest/5">

                    <a href="{{ route('news.show', $item->slug) }}" class="block overflow-hidden">
                        @if ($item->featured_image_path)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::url($item->featured_image_path) }}"
                                alt="{{ $item->title }}"
                                class="aspect-[1.65] w-full object-cover"
                                loading="lazy"
                            >
                        @else
                            <div class="flex aspect-[1.65] w-full items-center justify-center bg-[#f0f3ef] text-sm text-slate-400">
                                SUARA PELAJAR
                            </div>
                        @endif
                    </a>

                    <div class="p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <span class="eyebrow !tracking-[.12em]">
                                {{ $item->category?->name ?? 'Berita' }}
                            </span>
                            <time class="text-[10px] font-medium text-slate-400"
                                  datetime="{{ $item->published_at->toIso8601String() }}">
                                {{ $item->published_at->format('d/m/Y') }}
                            </time>
                        </div>

                        <h3 class="mt-3 font-display text-xl font-bold leading-snug tracking-[-.025em] text-forest">
                            <a href="{{ route('news.show', $item->slug) }}" class="hover:text-leaf">
                                {{ $item->title }}
                            </a>
                        </h3>

                        @if ($item->excerpt)
                            <p class="mt-3 text-sm leading-6 text-slate-600">
                                {{ $item->excerpt }}
                            </p>
                        @endif

                        <a href="{{ route('news.show', $item->slug) }}"
                           class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-leaf">
                            Selengkapnya <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-[#e9eee9] bg-[#f5f7f4] px-6 py-12 text-center">
                    <h3 class="font-display text-xl font-bold text-forest">Belum ada berita</h3>
                    <p class="mt-2 text-sm text-slate-600">
                        Berita terbaru akan ditampilkan setelah dipublikasikan.
                    </p>
                </div>
            @endforelse
        </div>
    </section>

    {{-- KATEGORI: tahap berikutnya --}}
    <section id="kategori" class="border-y border-[#e9eee9] bg-[#f5f7f4]">
        <div class="mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-16">
            <div class="mb-7 flex items-end justify-between">
                <div>
                    <p class="eyebrow">Jelajahi topik</p>
                    <h2 class="section-title mt-2 text-forest">Cerita dalam berbagai sudut</h2>
                </div>
                <span class="hidden text-sm text-slate-500 sm:block">
                    Pilih topik yang menarik bagimu
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach (['Organisasi' => '01', 'Kaderisasi' => '02', 'Pendidikan' => '03', 'Kegiatan' => '04', 'Sosial' => '05', 'Pelajar' => '06'] as $category => $number)
                    <a href="#berita"
                       class="group rounded-xl border border-[#e4eae4] bg-white p-4 transition hover:border-leaf hover:bg-forest sm:p-5">
                        <span class="text-[10px] font-bold tracking-widest text-gold">{{ $number }}</span>
                        <span class="mt-5 flex items-center justify-between font-display text-sm font-bold text-forest group-hover:text-white sm:text-base">
                            {{ $category }}
                            <span class="text-leaf transition group-hover:translate-x-1 group-hover:text-gold" aria-hidden="true">↗</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- PROFIL ORGANISASI --}}
    <section id="profil" class="mx-auto grid max-w-7xl gap-10 px-5 py-16 sm:px-8 sm:py-20 lg:grid-cols-2 lg:items-center lg:gap-16">
        <div class="relative">
            <img src="https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&w=1100&q=85"
                 alt="Ilustrasi kebersamaan anak muda"
                 class="aspect-[1.3] w-full rounded-2xl object-cover"
                 loading="lazy">
            <span class="absolute -bottom-4 right-4 rounded-lg bg-gold px-4 py-3 text-xs font-bold text-forest shadow-lg sm:right-8 sm:px-6 sm:py-4">
                Bertumbuh bersama pelajar
            </span>
        </div>

        <div class="pt-3 lg:py-8">
            <p class="eyebrow">Tentang organisasi</p>
            <h2 class="section-title mt-3 max-w-lg text-forest">
                Mengenal PC IPNU Kabupaten Bandung Barat
            </h2>
            <p class="mt-5 text-base leading-8 text-slate-600">
                Ruang ini akan mengenalkan organisasi, aktivitas, serta informasi resmi PC IPNU Kabupaten Bandung Barat. Konten profil lebih lengkap akan dimuat setelah data organisasi terverifikasi tersedia.
            </p>
            <p class="mt-3 text-sm leading-7 text-slate-500">
                SUARA PELAJAR menjadi media informasi dan aspirasi pelajar yang dikelola dengan semangat belajar, berkarya, dan berkhidmat.
            </p>
            <a href="{{ route('profile') }}"
               class="mt-7 inline-flex items-center gap-3 rounded-lg bg-forest px-5 py-3 text-sm font-bold text-white transition hover:bg-leaf">
                Kenali Organisasi <span aria-hidden="true">→</span>
            </a>
        </div>
    </section>

    {{-- AGENDA --}}
    <section id="agenda" class="bg-forest text-white">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow !text-[#e7cd8f]">Catat tanggalnya</p>
                    <h2 class="section-title mt-2">Agenda kegiatan</h2>
                    <p class="mt-3 text-sm text-white/65">
                        Informasi kegiatan pelajar dan organisasi.
                    </p>
                </div>
                <a href="{{ route('events.index') }}"
                   class="inline-flex items-center gap-2 text-sm font-bold text-[#e7cd8f] hover:text-white">
                    Lihat Semua Agenda <span aria-hidden="true">→</span>
                </a>
            </div>

            <div class="divide-y divide-white/15 border-y border-white/15">
                @forelse ($events as $event)
                    <article class="grid gap-4 py-5 sm:grid-cols-[90px_1fr_auto] sm:items-center sm:gap-7 sm:py-6">
                        <div class="flex items-center gap-3 sm:block sm:text-center">
                            <span class="font-display text-3xl font-extrabold leading-none text-[#e7cd8f]">
                                {{ $event->start_at->format('d') }}
                            </span>
                            <span class="text-[10px] font-bold tracking-[.15em] text-white/55 sm:mt-2 sm:block">
                                {{ strtoupper($event->start_at->translatedFormat('M Y')) }}
                            </span>
                        </div>

                        <div>
                            <h3 class="font-display text-lg font-bold">{{ $event->title }}</h3>
                            @if ($event->location)
                                <p class="mt-1 text-xs font-semibold text-[#e7cd8f]">
                                    {{ $event->location }}
                                </p>
                            @endif
                            @if ($event->excerpt)
                                <p class="mt-2 text-sm leading-6 text-white/65">
                                    {{ $event->excerpt }}
                                </p>
                            @endif
                        </div>

                        <a href="{{ route('events.show', $event->slug) }}"
                           class="inline-flex items-center gap-2 text-sm font-bold text-white/80 hover:text-[#e7cd8f]">
                            Detail <span aria-hidden="true">→</span>
                        </a>
                    </article>
                @empty
                    <p class="py-8 text-sm text-white/65">
                        Belum ada agenda kegiatan yang dipublikasikan.
                    </p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- ARTIKEL --}}
    <section id="artikel" class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
        <div class="mb-8">
            <p class="eyebrow">Bacaan pilihan</p>
            <h2 class="section-title mt-2 text-forest">Gagasan yang menggerakkan</h2>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            @forelse ($articles as $article)
                <article class="group grid overflow-hidden rounded-2xl bg-[#f5f7f4] sm:grid-cols-[.9fr_1.1fr]">
                    <a href="{{ route('articles.show', $article->slug) }}" class="overflow-hidden">
                        @if ($article->featured_image_path)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::url($article->featured_image_path) }}"
                                alt="{{ $article->title }}"
                                class="h-full min-h-52 w-full object-cover transition duration-500 group-hover:scale-105"
                                loading="lazy"
                            >
                        @else
                            <div class="flex h-full min-h-52 w-full items-center justify-center bg-[#e9eee9] text-sm text-slate-400">
                                SUARA PELAJAR
                            </div>
                        @endif
                    </a>

                    <div class="p-6 sm:p-7">
                        <p class="eyebrow">{{ $article->articleCategory?->name ?? 'Artikel' }}</p>
                        <h3 class="mt-3 font-display text-xl font-bold leading-snug text-forest">
                            {{ $article->title }}
                        </h3>
                        <time class="mt-2 block text-[11px] text-slate-500"
                              datetime="{{ $article->published_at->toIso8601String() }}">
                            {{ $article->published_at->format('d/m/Y') }}
                        </time>
                        @if ($article->excerpt)
                            <p class="mt-3 text-sm leading-6 text-slate-600">
                                {{ $article->excerpt }}
                            </p>
                        @endif
                        <a href="{{ route('articles.show', $article->slug) }}"
                           class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-leaf">
                            Baca artikel <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-[#e9eee9] bg-[#f5f7f4] px-6 py-12 text-center">
                    <h3 class="font-display text-xl font-bold text-forest">Belum ada artikel</h3>
                    <p class="mt-2 text-sm text-slate-600">
                        Artikel akan ditampilkan setelah dipublikasikan.
                    </p>
                </div>
            @endforelse
        </div>
    </section>

    
    {{-- GALERI --}}
    <section id="galeri" class="border-y border-[#e9eee9] bg-[#f5f7f4]">
        <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
            <div class="mb-8 flex items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Momen kebersamaan</p>
                    <h2 class="section-title mt-2 text-forest">
                        Cerita dalam bingkai
                    </h2>
                </div>

                <a
                    href="{{ route('gallery') }}"
                    class="hidden items-center gap-2 text-sm font-bold text-leaf hover:text-forest sm:inline-flex"
                >
                    Lihat Galeri
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            @if ($galleryPhotos->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4">
                    @foreach ($galleryPhotos as $index => $photo)
                        <a
                            href="{{ route('gallery') }}"
                            class="gallery-tile overflow-hidden rounded-xl {{ $index === 0 ? 'col-span-2 row-span-2' : '' }}"
                        >
                            <img
                                src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($photo->image_path) }}"
                                alt="{{ $photo->caption ?: 'Dokumentasi kegiatan IPNU Kabupaten Bandung Barat' }}"
                                class="{{ $index === 0 ? 'aspect-square' : 'aspect-[1.4]' }} w-full object-cover"
                                loading="lazy"
                            >
                        </a>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-dashed border-[#cbdccf] bg-white px-6 py-12 text-center">
                    <p class="text-sm font-semibold text-slate-500">
                        Dokumentasi kegiatan belum tersedia.
                    </p>
                </div>
            @endif

            <a
                href="{{ route('gallery') }}"
                class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-leaf sm:hidden"
            >
                Lihat Galeri
                <span aria-hidden="true">→</span>
            </a>
        </div>
    </section>


    {{-- CTA --}}
    <section class="px-5 py-14 sm:px-8 sm:py-16">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 overflow-hidden rounded-2xl bg-[#eaf2ec] px-6 py-9 sm:flex-row sm:items-center sm:justify-between sm:px-10 sm:py-11">
            <div class="max-w-2xl">
                <p class="eyebrow">Ruangmu, suaramu</p>
                <h2 class="mt-2 font-display text-2xl font-extrabold tracking-[-.035em] text-forest sm:text-3xl">
                    Mari tumbuh dan bergerak bersama.
                </h2>
                <p class="mt-3 text-sm leading-6 text-slate-600">
                    Ikuti informasi dan kegiatan organisasi. Bersama pelajar, hadirkan cerita yang membawa arti.
                </p>
            </div>
            <a href="{{ route('profile') }}"
               class="inline-flex shrink-0 items-center justify-center gap-3 rounded-lg bg-forest px-5 py-3 text-sm font-bold text-white transition hover:bg-leaf">
                Ikuti Informasi <span aria-hidden="true">→</span>
            </a>
        </div>
    </section>

</main>
@endsection
