
@extends('layouts.app')

@section('title', $item->title . ' — SUARA PELAJAR')

@section('content')
<main id="main-content" class="mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">

    <nav aria-label="Breadcrumb" class="mb-8 text-xs font-medium text-slate-500">
        <a href="{{ route('home') }}" class="hover:text-leaf">Beranda</a>
        <span class="mx-2 text-slate-300">/</span>
        <a href="{{ route($type . '.index') }}" class="hover:text-leaf">
            {{ $section }}
        </a>
        <span class="mx-2 text-slate-300">/</span>
        <span class="text-forest">Detail</span>
    </nav>

    <article>
        <div class="mx-auto max-w-3xl text-center">

            <span class="eyebrow">
                @if ($type === 'news')
                    {{ $item->category?->name ?? 'Berita' }}
                @else
                    {{ $item->articleCategory?->name ?? 'Artikel' }}
                @endif
            </span>

            <h1 class="mt-3 font-display text-3xl font-extrabold leading-tight tracking-[-.045em] text-forest sm:text-5xl">
                {{ $item->title }}
            </h1>

            <time
                class="mt-4 block text-sm text-slate-500"
                datetime="{{ $item->published_at->toIso8601String() }}"
            >
                {{ $item->published_at->format('d/m/Y') }}
            </time>

            @if ($item->excerpt)
                <p class="mx-auto mt-5 max-w-2xl text-base leading-7 text-slate-600">
                    {{ $item->excerpt }}
                </p>
            @endif
        </div>

        @if ($item->featured_image_path)
            <img
                src="{{ \Illuminate\Support\Facades\Storage::url($item->featured_image_path) }}"
                alt="{{ $item->title }}"
                class="mt-9 aspect-[1.9] w-full rounded-2xl object-cover"
                fetchpriority="high"
            >
        @endif

        <div class="mx-auto mt-8 max-w-3xl">

            @if ($item->author_name)
                <p class="mb-5 text-sm text-slate-500">
                    Penulis: {{ $item->author_name }}
                </p>
            @endif

            <div class="article-content text-base leading-8 text-slate-700">
                {!! $contentHtml !!}
            </div>

            <a
                href="{{ route($type . '.index') }}"
                class="mt-8 inline-flex items-center gap-2 text-sm font-bold text-leaf hover:text-forest"
            >
                <span aria-hidden="true">←</span>
                Kembali ke {{ strtolower($section) }}
            </a>

        </div>
    </article>
</main>
@endsection
