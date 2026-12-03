@extends('layouts.admin')

@section('title', 'Dashboard Admin — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    <section aria-labelledby="welcome-title">
        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">Ringkasan portal</p>
        <h2 id="welcome-title" class="mt-2 font-display text-2xl font-extrabold tracking-[-.035em] text-forest sm:text-3xl">Selamat datang, {{ $identity['name'] }}</h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">Ringkasan aktivitas portal SUARA PELAJAR.</p>
    </section>

    <section class="mt-7" aria-labelledby="statistics-title">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h3 id="statistics-title" class="font-display text-base font-bold text-forest">Statistik konten</h3>
                <p class="mt-1 text-xs text-slate-400">Angka produksi belum tersedia pada tahap ini.</p>
            </div>
            <span class="rounded-full border border-[#e7ece8] bg-white px-3 py-1.5 text-[10px] font-semibold text-slate-500">Data contoh publik tidak dihitung</span>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statistics as $statistic)
                <x-admin.stat-card
                    :label="$statistic['label']"
                    :value="$statistic['value']"
                    :description="$statistic['description']"
                    :icon="$statistic['icon']"
                />
            @endforeach
        </div>
    </section>

    <section class="mt-7" aria-labelledby="activity-title">
        <div class="mb-4">
            <h3 id="activity-title" class="font-display text-base font-bold text-forest">Aktivitas Terbaru</h3>
            <p class="mt-1 text-xs text-slate-400">Aktivitas pengelolaan akan muncul di sini jika fiturnya tersedia.</p>
        </div>
        <x-admin.empty-state
            title="Belum ada aktivitas"
            description="Belum ada data aktivitas yang dikelola melalui dashboard. Tidak ada log aktivitas produksi yang dibaca atau dibuat pada tahap ini."
            icon="spark"
        />
    </section>
</x-admin.panel-layout>
@endsection
