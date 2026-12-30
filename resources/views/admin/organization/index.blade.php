
@extends('layouts.admin')

@section('title', 'Struktur Kepengurusan — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">

    <div class="mb-6">
        <nav aria-label="Breadcrumb" class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.dashboard') }}" class="transition hover:text-leaf">Dashboard</a>
            <span>/</span>
            <span class="font-bold text-leaf" aria-current="page">Struktur Kepengurusan</span>
        </nav>

        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">
            Manajemen organisasi
        </p>

        <h2 class="mt-2 font-display text-2xl font-extrabold tracking-[-.035em] text-forest sm:text-3xl">
            Struktur Kepengurusan
        </h2>

        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
            Kelola periode kepengurusan dan susunan pengurus pada unit organisasi sesuai hak akses Anda.
        </p>
    </div>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
            {{ session('status') }}
        </div>
    @endif

    <section class="mb-6 grid gap-4 sm:grid-cols-3" aria-label="Ringkasan organisasi">
        <article class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm">
            <p class="text-xs font-bold text-slate-500">Unit organisasi</p>
            <p class="mt-2 font-display text-3xl font-extrabold text-forest">
                {{ number_format($units->total(), 0, ',', '.') }}
            </p>
            <p class="mt-2 text-[11px] text-slate-400">Unit dalam cakupan akses Anda</p>
        </article>

        <article class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm">
            <p class="text-xs font-bold text-slate-500">Periode aktif</p>
            <p class="mt-2 font-display text-3xl font-extrabold text-forest">
                {{ number_format($units->getCollection()->filter(fn ($unit) => $unit->activeOrganizationPeriod->isNotEmpty())->count(), 0, ',', '.') }}
            </p>
            <p class="mt-2 text-[11px] text-slate-400">Unit dengan periode aktif</p>
        </article>

        <article class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm">
            <p class="text-xs font-bold text-slate-500">Belum memiliki periode aktif</p>
            <p class="mt-2 font-display text-3xl font-extrabold text-forest">
                {{ number_format($units->getCollection()->filter(fn ($unit) => $unit->activeOrganizationPeriod->isEmpty())->count(), 0, ',', '.') }}
            </p>
            <p class="mt-2 text-[11px] text-slate-400">Unit yang perlu diperbarui</p>
        </article>
    </section>

    <section aria-label="Daftar unit organisasi">
        <div class="mb-3 flex items-center justify-between gap-3 px-1">
            <h3 class="font-display text-lg font-extrabold text-forest">
                Daftar Unit Organisasi
            </h3>
            <span class="text-xs text-slate-400">
                {{ number_format($units->total(), 0, ',', '.') }} unit
            </span>
        </div>

        @if ($units->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#cbdccf] bg-white px-5 py-12 text-center shadow-sm">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-[#edf5ef] text-leaf">
                    <x-admin.icon name="users" class="h-7 w-7" />
                </span>

                <h3 class="mt-4 font-display text-lg font-extrabold text-forest">
                    Belum ada unit organisasi
                </h3>

                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                    Unit organisasi yang tersedia dalam cakupan akses Anda akan ditampilkan di sini.
                </p>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] border-collapse text-left">
                        <thead class="bg-[#f7f9f7] text-[10px] font-extrabold uppercase tracking-[.12em] text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Unit Organisasi</th>
                                <th scope="col" class="px-4 py-3.5">Jenis Unit</th>
                                <th scope="col" class="px-4 py-3.5">Periode Aktif</th>
                                <th scope="col" class="px-4 py-3.5">Jumlah Pengurus</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[#edf1ed]">
                            @foreach ($units as $unit)
                                @php
                                    $activePeriod = $unit->activeOrganizationPeriod->first();

                                    $unitType = match ($unit->type) {
                                        'pc' => 'Pimpinan Cabang',
                                        'pac' => 'Pimpinan Anak Cabang',
                                        'pk' => 'Pimpinan Komisariat',
                                        default => strtoupper($unit->type),
                                    };
                                @endphp

                                <tr class="transition-colors hover:bg-[#fbfcfb]">
                                    <td class="px-5 py-4">
                                        <p class="font-bold text-forest">{{ $unit->name }}</p>
                                        <p class="mt-1 text-xs text-slate-400">{{ $unitType }}</p>
                                    </td>

                                    <td class="px-4 py-4 text-sm text-slate-600">
                                        {{ strtoupper($unit->type) }}
                                    </td>

                                    <td class="px-4 py-4">
                                        @if ($activePeriod)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-[11px] font-bold text-green-800">
                                                <span class="size-1.5 rounded-full bg-green-600"></span>
                                                {{ $activePeriod->name }}
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800">
                                                Belum ada periode aktif
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-4 text-sm text-slate-600">
                                        {{ number_format($activePeriod?->members_count ?? 0, 0, ',', '.') }} orang
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="flex justify-end">
                                            <a href="{{ route('admin.organization.periods.index', $unit) }}"
                                                class="inline-flex min-h-9 items-center rounded-lg bg-[#e9f2ec] px-3 text-xs font-bold text-forest transition hover:bg-[#dceadd] focus:outline-none focus:ring-2 focus:ring-leaf">
                                                Kelola Periode
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-[#edf1ed] px-4 py-3 sm:px-5">
                    {{ $units->links() }}
                </div>
            </div>
        @endif
    </section>

</x-admin.panel-layout>
@endsection
