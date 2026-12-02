@extends('layouts.app')

@section('title', $title . ' — SUARA PELAJAR')

@section('content')
<main id="main-content" class="bg-white">
    <section class="border-b border-[#e8eee8] bg-[#f5f7f4]">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">
            <nav aria-label="Breadcrumb" class="mb-5 text-xs font-medium text-slate-500"><a href="{{ route('home') }}" class="hover:text-leaf">Beranda</a><span class="mx-2 text-slate-300">/</span><span class="text-forest">{{ $title }}</span></nav>
            <p class="eyebrow">Jelajahi SUARA PELAJAR</p><h1 class="section-title mt-2 text-forest">{{ $title }}</h1><p class="mt-3 max-w-2xl text-sm leading-7 text-slate-600">{{ $description }}</p>
        </div>
    </section>
    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">
        @if ($type === 'news')
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($paginator as $item)
                    <article class="story-card overflow-hidden rounded-2xl border border-[#e9eee9] bg-white transition hover:-translate-y-1 hover:shadow-xl hover:shadow-forest/5">
                        <a href="{{ route('news.show', $item['slug']) }}" class="block overflow-hidden"><img src="https://images.unsplash.com/{{ $item['image'] }}?auto=format&fit=crop&w=760&q=80" alt="Ilustrasi {{ strtolower($item['category']) }}" class="aspect-[1.65] w-full object-cover" loading="lazy"></a>
                        <div class="p-5 sm:p-6"><div class="flex items-center justify-between gap-3"><span class="eyebrow !tracking-[.12em]">{{ $item['category'] }}</span><time class="text-[10px] font-medium text-slate-400" datetime="{{ $item['date'] }}">Contoh · {{ date('d/m/Y', strtotime($item['date'])) }}</time></div><h2 class="mt-3 font-display text-xl font-bold leading-snug tracking-[-.025em] text-forest"><a href="{{ route('news.show', $item['slug']) }}" class="hover:text-leaf">{{ $item['title'] }}</a></h2><p class="mt-3 text-sm leading-6 text-slate-600">{{ $item['excerpt'] }}</p><a href="{{ route('news.show', $item['slug']) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-leaf">Baca berita <span aria-hidden="true">→</span></a></div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="grid gap-6 lg:grid-cols-2">
                @foreach ($paginator as $item)
                    <article class="group grid overflow-hidden rounded-2xl bg-[#f5f7f4] sm:grid-cols-[.9fr_1.1fr]">
                        <a href="{{ route('articles.show', $item['slug']) }}" class="overflow-hidden"><img src="https://images.unsplash.com/{{ $item['image'] }}?auto=format&fit=crop&w=760&q=80" alt="Ilustrasi artikel {{ strtolower($item['category']) }}" class="h-full min-h-52 w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy"></a>
                        <div class="p-6 sm:p-7"><p class="eyebrow">{{ $item['category'] }}</p><h2 class="mt-3 font-display text-xl font-bold leading-snug text-forest"><a href="{{ route('articles.show', $item['slug']) }}" class="hover:text-leaf">{{ $item['title'] }}</a></h2><time class="mt-2 block text-[11px] text-slate-500" datetime="{{ $item['date'] }}">Contoh · {{ date('d/m/Y', strtotime($item['date'])) }}</time><p class="mt-3 text-sm leading-6 text-slate-600">{{ $item['excerpt'] }}</p><a href="{{ route('articles.show', $item['slug']) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-leaf">Baca artikel <span aria-hidden="true">→</span></a></div>
                    </article>
                @endforeach
            </div>
        @endif
        <div class="mt-10">{{ $paginator->links() }}</div>
    </section>
</main>
@endsection
