@extends('layouts.admin')

@section('title', 'Periode Kepengurusan — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">

    <div class="mb-6">
        <nav class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-leaf">Dashboard</a>
            <span>/</span>
            <a href="{{ route('admin.organization.profile') }}" class="hover:text-leaf">Struktur Kepengurusan</a>
            <span>/</span>
            <span class="font-bold text-leaf">Periode</span>
        </nav>

        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">
            Riwayat kepengurusan
        </p>

        <div class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-display text-2xl font-extrabold text-forest sm:text-3xl">
                    Periode Kepengurusan
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    {{ $unit->name }}
                </p>
            </div>

            @if (auth()->user()->hasPermissionTo('content.create'))
                <a href="{{ route('admin.organization.periods.create', $unit) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-forest px-5 text-sm font-bold text-white shadow-sm transition hover:bg-[#1d6043]">
                    + Tambah Periode
                </a>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="mb-5 grid gap-4 sm:grid-cols-2">
        <article class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm">
            <p class="text-xs font-bold text-slate-500">Total periode</p>
            <p class="mt-2 font-display text-3xl font-extrabold text-forest">
                {{ number_format($periods->total(), 0, ',', '.') }}
            </p>
        </article>

        <article class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm">
            <p class="text-xs font-bold text-slate-500">Periode aktif</p>
            <p class="mt-2 font-display text-3xl font-extrabold text-forest">
                {{ number_format($periods->getCollection()->where('is_active', true)->count(), 0, ',', '.') }}
            </p>
        </article>
    </div>

    @if ($periods->isEmpty())
        <div class="rounded-2xl border border-dashed border-[#cbdccf] bg-white px-5 py-12 text-center shadow-sm">
            <h3 class="font-display text-lg font-extrabold text-forest">
                Belum ada periode kepengurusan
            </h3>
            <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                Tambahkan periode kepengurusan untuk mulai menyusun daftar pengurus.
            </p>

            @if (auth()->user()->hasPermissionTo('content.create'))
                <a href="{{ route('admin.organization.periods.create', $unit) }}"
                    class="mt-5 inline-flex min-h-10 items-center rounded-xl bg-forest px-4 text-sm font-bold text-white hover:bg-[#1d6043]">
                    + Tambah Periode Pertama
                </a>
            @endif
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-[#e5ebe6] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[800px] border-collapse text-left">
                    <thead class="bg-[#f7f9f7] text-[10px] font-extrabold uppercase tracking-[.12em] text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Nama Periode</th>
                            <th class="px-4 py-3.5">Tanggal Mulai</th>
                            <th class="px-4 py-3.5">Tanggal Selesai</th>
                            <th class="px-4 py-3.5">Jumlah Pengurus</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#edf1ed]">
                        @foreach ($periods as $period)
                            <tr class="transition-colors hover:bg-[#fbfcfb]">
                                <td class="px-5 py-4">
                                    <p class="font-bold text-forest">{{ $period->name }}</p>
                                </td>

                                <td class="px-4 py-4 text-sm text-slate-600">
                                    {{ $period->start_date?->format('d M Y') }}
                                </td>

                                <td class="px-4 py-4 text-sm text-slate-600">
                                    {{ $period->end_date?->format('d M Y') }}
                                </td>

                                <td class="px-4 py-4 text-sm text-slate-600">
                                    {{ number_format($period->members_count, 0, ',', '.') }} orang
                                </td>

                                <td class="px-4 py-4">
                                    @if ($period->is_active)
                                        <span class="inline-flex rounded-full bg-green-50 px-2.5 py-1 text-[11px] font-bold text-green-800">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">
                                            Diarsipkan
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.organization.members.index', [$unit, $period]) }}"
                                            class="rounded-lg border border-[#c9ddcd] px-3 py-2 text-xs font-bold text-forest hover:bg-[#f0f6f1]">
                                            Anggota
                                        </a>

                                        @if (auth()->user()->hasPermissionTo('content.update'))
                                            <a href="{{ route('admin.organization.periods.edit', [$unit, $period]) }}"
                                                class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">
                                                Edit
                                            </a>

                                            @unless ($period->is_active)
                                                <form method="POST"
                                                    action="{{ route('admin.organization.periods.activate', [$unit, $period]) }}"
                                                    onsubmit="return confirm('Aktifkan periode ini? Periode aktif sebelumnya akan otomatis diarsipkan.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                        class="rounded-lg bg-forest px-3 py-2 text-xs font-bold text-white hover:bg-[#1d6043]">
                                                        Aktifkan
                                                    </button>
                                                </form>
                                            @endunless
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-[#edf1ed] px-4 py-3 sm:px-5">
                {{ $periods->links() }}
            </div>
        </div>
    @endif

</x-admin.panel-layout>
@endsection
