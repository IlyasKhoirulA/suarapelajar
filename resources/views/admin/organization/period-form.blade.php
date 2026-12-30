@extends('layouts.admin')

@section('title', $pageTitle . ' — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">

    <div class="mb-6">
        <nav class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-leaf">Dashboard</a>
            <span>/</span>
            <a href="{{ route('admin.organization.profile') }}" class="hover:text-leaf">Struktur Kepengurusan</a>
            <span>/</span>
            <a href="{{ route('admin.organization.periods.index', $unit) }}" class="hover:text-leaf">Periode</a>
            <span>/</span>
            <span class="font-bold text-leaf">{{ $pageTitle }}</span>
        </nav>

        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">
            Pengaturan organisasi
        </p>

        <h2 class="mt-2 font-display text-2xl font-extrabold text-forest sm:text-3xl">
            {{ $pageTitle }}
        </h2>

        <p class="mt-2 text-sm text-slate-500">
            {{ $unit->name }}
        </p>
    </div>

    <div class="max-w-3xl rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-7">

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-bold">Periksa kembali data berikut:</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $formAction }}" class="space-y-5">
            @csrf

            @if ($method !== 'POST')
                @method($method)
            @endif

            <div>
                <label for="name" class="mb-2 block text-sm font-bold text-slate-700">
                    Nama Periode <span class="text-red-500">*</span>
                </label>

                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $period->name) }}"
                    placeholder="Contoh: Masa Khidmat 2025–2027"
                    maxlength="100"
                    required
                    class="min-h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15"
                >

                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="start_date" class="mb-2 block text-sm font-bold text-slate-700">
                        Tanggal Mulai <span class="text-red-500">*</span>
                    </label>

                    <input
                        id="start_date"
                        name="start_date"
                        type="date"
                        value="{{ old('start_date', $period->start_date?->format('Y-m-d')) }}"
                        required
                        class="min-h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15"
                    >

                    @error('start_date')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="end_date" class="mb-2 block text-sm font-bold text-slate-700">
                        Tanggal Selesai <span class="text-red-500">*</span>
                    </label>

                    <input
                        id="end_date"
                        name="end_date"
                        type="date"
                        value="{{ old('end_date', $period->end_date?->format('Y-m-d')) }}"
                        required
                        class="min-h-12 w-full rounded-xl border border-slate-200 px-4 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15"
                    >

                    @error('end_date')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="rounded-xl border border-[#e5ebe6] bg-[#f7f9f7] p-4">
                <p class="text-sm font-bold text-forest">Informasi periode</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">
                    Periode yang baru dibuat belum otomatis aktif. Setelah data pengurus disiapkan, Anda dapat mengaktifkannya melalui halaman daftar periode. Periode aktif sebelumnya akan otomatis diarsipkan.
                </p>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-[#edf1ed] pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.organization.periods.index', $unit) }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-bold text-slate-600 transition hover:bg-slate-50">
                    Batal
                </a>

                <button type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-forest px-6 text-sm font-bold text-white shadow-sm transition hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf focus:ring-offset-2">
                    Simpan Periode
                </button>
            </div>
        </form>
    </div>

</x-admin.panel-layout>
@endsection
