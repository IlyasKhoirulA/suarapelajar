
@extends('layouts.app')

@section('title', $title . ' — SUARA PELAJAR')

@section('content')
<main id="main-content" class="bg-white">
    <section class="border-b border-[#e8eee8] bg-[#f5f7f4]">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">
            <nav aria-label="Breadcrumb" class="mb-5 text-xs font-medium text-slate-500">
                <a href="{{ route('home') }}" class="hover:text-leaf">Beranda</a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-forest">{{ $title }}</span>
            </nav>

            <p class="eyebrow">Jelajahi SUARA PELAJAR</p>
            <h1 class="section-title mt-2 text-forest">{{ $title }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-slate-600">
                {{ $description }}
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">

        @if ($type === 'news')
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($paginator as $item)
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

                                <time
                                    class="text-[10px] font-medium text-slate-400"
                                    datetime="{{ $item->published_at->toIso8601String() }}"
                                >
                                    {{ $item->published_at->format('d/m/Y') }}
                                </time>
                            </div>

                            <h2 class="mt-3 font-display text-xl font-bold leading-snug tracking-[-.025em] text-forest">
                                <a href="{{ route('news.show', $item->slug) }}" class="hover:text-leaf">
                                    {{ $item->title }}
                                </a>
                            </h2>

                            <p class="mt-3 text-sm leading-6 text-slate-600">
                                {{ $item->excerpt }}
                            </p>

                            <a href="{{ route('news.show', $item->slug) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-leaf">
                                Baca berita
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-2xl border border-[#e9eee9] bg-[#f5f7f4] px-6 py-12 text-center">
                        <h2 class="font-display text-xl font-bold text-forest">
                            Belum ada berita
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Berita terbaru akan ditampilkan di halaman ini setelah dipublikasikan.
                        </p>
                    </div>
                @endforelse
            </div>

        @else
            <div class="grid gap-6 lg:grid-cols-2">
                @forelse ($paginator as $item)
                    <article class="group grid overflow-hidden rounded-2xl bg-[#f5f7f4] sm:grid-cols-[.9fr_1.1fr]">

                        <a href="{{ route('articles.show', $item->slug) }}" class="overflow-hidden">
                            @if ($item->featured_image_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::url($item->featured_image_path) }}"
                                    alt="{{ $item->title }}"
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
                            <p class="eyebrow">
                                {{ $item->articleCategory?->name ?? 'Artikel' }}
                            </p>

                            <h2 class="mt-3 font-display text-xl font-bold leading-snug text-forest">
                                <a href="{{ route('articles.show', $item->slug) }}" class="hover:text-leaf">
                                    {{ $item->title }}
                                </a>
                            </h2>

                            <time
                                class="mt-2 block text-[11px] text-slate-500"
                                datetime="{{ $item->published_at->toIso8601String() }}"
                            >
                                {{ $item->published_at->format('d/m/Y') }}
                            </time>

                            <p class="mt-3 text-sm leading-6 text-slate-600">
                                {{ $item->excerpt }}
                            </p>

                            <a href="{{ route('articles.show', $item->slug) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-leaf">
                                Baca artikel
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-2xl border border-[#e9eee9] bg-[#f5f7f4] px-6 py-12 text-center">
                        <h2 class="font-display text-xl font-bold text-forest">
                            Belum ada artikel
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Artikel terbaru akan ditampilkan di halaman ini setelah dipublikasikan.
                        </p>
                    </div>
                @endforelse
            </div>
        @endif

        <div class="mt-10">
            {{ $paginator->links() }}
        </div>
    </section>
</main>
@endsection
