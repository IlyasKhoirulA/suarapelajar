@extends('layouts.app')

@section('title', $event->title . ' — SUARA PELAJAR')

@section('content')
<main id="main-content" class="mx-auto max-w-5xl px-5 py-10 sm:px-8 sm:py-14">

    {{-- Breadcrumb --}}
    <nav aria-label="Breadcrumb" class="mb-8 text-xs font-medium text-slate-500">

        <a href="{{ route('home') }}" class="hover:text-leaf">
            Beranda
        </a>

        <span class="mx-2 text-slate-300">/</span>

        <a href="{{ route('events.index') }}" class="hover:text-leaf">
            Agenda
        </a>

        <span class="mx-2 text-slate-300">/</span>

        <span class="text-forest">Detail</span>

    </nav>

    <article class="mx-auto max-w-4xl">

        {{-- Label --}}
        <span class="rounded-full bg-[#fcf3dc] px-3 py-1.5 text-[10px] font-bold text-[#70591e]">
            Agenda
        </span>

        {{-- Judul agenda --}}
        <h1 class="mt-4 font-display text-3xl font-extrabold leading-tight tracking-[-.045em] text-forest sm:text-5xl">
            {{ $event->title }}
        </h1>

        {{-- Informasi tanggal dan lokasi --}}
        <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-500">

            <time datetime="{{ $event->start_at->toIso8601String() }}">
                {{ $event->start_at->translatedFormat('d F Y, H:i') }}
            </time>

            @if ($event->end_at)
                <span>
                    Sampai {{ $event->end_at->translatedFormat('d F Y, H:i') }}
                </span>
            @endif

            @if ($event->location)
                <span>
                    {{ $event->location }}
                </span>
            @endif

        </div>

        {{-- Gambar agenda --}}
        @if ($event->featured_image_path)

            <img
                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->featured_image_path) }}"
                alt="{{ $event->title }}"
                class="mt-8 aspect-[1.9] w-full rounded-2xl object-cover"
                fetchpriority="high"
            >

        @endif

        {{-- Ringkasan agenda --}}
        @if ($event->excerpt)

            <p class="mt-7 text-base leading-8 text-slate-700">
                {{ $event->excerpt }}
            </p>

        @endif

        {{-- Isi agenda --}}
        <div class="prose prose-slate mt-5 max-w-none text-base leading-8">
            {!! $contentHtml !!}
        </div>

        {{-- Penyelenggara --}}
        @if ($event->organizer)

            <div class="mt-8 border-t border-[#e8eee8] pt-5 text-sm text-slate-500">

                Penyelenggara:

                <strong class="text-forest">
                    {{ $event->organizer }}
                </strong>

            </div>

        @endif

        {{-- Kembali ke daftar agenda --}}
        <a
            href="{{ route('events.index') }}"
            class="mt-8 inline-flex items-center gap-2 text-sm font-bold text-leaf hover:text-forest"
        >
            <span aria-hidden="true">←</span>
            Kembali ke agenda
        </a>

    </article>

</main>
@endsection
