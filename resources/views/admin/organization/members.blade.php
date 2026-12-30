@extends('layouts.admin')

@section('title', 'Anggota Kepengurusan — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">

    <div class="mb-6">
        <nav class="mb-3 flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-leaf">Dashboard</a>
            <span>/</span>
            <a href="{{ route('admin.organization.profile') }}" class="hover:text-leaf">Struktur Kepengurusan</a>
            <span>/</span>
            <a href="{{ route('admin.organization.periods.index', $unit) }}" class="hover:text-leaf">Periode</a>
            <span>/</span>
            <span class="font-bold text-leaf">Anggota</span>
        </nav>

        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">
            Susunan pengurus
        </p>

        <h2 class="mt-2 font-display text-2xl font-extrabold text-forest sm:text-3xl">
            Anggota Kepengurusan
        </h2>

        <p class="mt-2 text-sm text-slate-500">
            {{ $unit->name }} · {{ $period->name }}
        </p>
    </div>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-bold">Periksa kembali data yang dimasukkan:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form tambah anggota --}}
    @if (auth()->user()->hasPermissionTo('content.create'))
        <section class="mb-7 rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5">
                <h3 class="font-display text-lg font-extrabold text-forest">
                    Tambah Anggota Pengurus
                </h3>
                <p class="mt-1 text-xs text-slate-500">
                    Masukkan nama, jabatan, dan bidang kepengurusan.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.organization.members.store', [$unit, $period]) }}" class="space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="new-name" class="mb-1.5 block text-xs font-bold text-slate-600">Nama Lengkap *</label>
                        <input id="new-name" name="name" type="text" value="{{ old('name') }}" required maxlength="255"
                            placeholder="Nama lengkap pengurus"
                            class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15">
                    </div>

                    <div>
                        <label for="new-position" class="mb-1.5 block text-xs font-bold text-slate-600">Jabatan *</label>
                        <input id="new-position" name="position" type="text" value="{{ old('position') }}" required maxlength="255"
                            placeholder="Contoh: Ketua"
                            class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15">
                    </div>

                    <div>
                        <label for="new-department" class="mb-1.5 block text-xs font-bold text-slate-600">Bidang / Departemen</label>
                        <input id="new-department" name="department" type="text" value="{{ old('department') }}" maxlength="255"
                            placeholder="Contoh: Organisasi"
                            class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15">
                    </div>

                    <div>
                        <label for="new-sort-order" class="mb-1.5 block text-xs font-bold text-slate-600">Urutan Tampil *</label>
                        <input id="new-sort-order" name="sort_order" type="number" value="{{ old('sort_order', 0) }}" min="0" max="9999" required
                            class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none focus:border-leaf focus:ring-2 focus:ring-leaf/15">
                    </div>
                </div>

                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="is_active" value="1" checked class="size-4 rounded border-slate-300 accent-[#236b4d]">
                    Tampilkan anggota pada susunan pengurus
                </label>

                <div class="flex justify-end border-t border-[#edf1ed] pt-4">
                    <button type="submit" class="min-h-11 rounded-xl bg-forest px-5 text-sm font-bold text-white transition hover:bg-[#1d6043]">
                        + Simpan Anggota
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- Daftar anggota --}}
    <section>
        <div class="mb-3 flex items-center justify-between gap-3 px-1">
            <h3 class="font-display text-lg font-extrabold text-forest">Daftar Pengurus</h3>
            <span class="text-xs text-slate-400">{{ number_format($members->total(), 0, ',', '.') }} orang</span>
        </div>

        @if ($members->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#cbdccf] bg-white px-5 py-12 text-center shadow-sm">
                <h3 class="font-display text-lg font-extrabold text-forest">Belum ada anggota pengurus</h3>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                    Gunakan formulir di atas untuk menambahkan pengurus pertama.
                </p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($members as $member)
                    <article class="rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm">
                        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h4 class="font-bold text-forest">{{ $member->name }}</h4>
                                <p class="mt-1 text-sm text-slate-600">{{ $member->position }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ $member->department ?: 'Tanpa bidang khusus' }}</p>
                            </div>

                            <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $member->is_active ? 'bg-green-50 text-green-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $member->is_active ? 'Ditampilkan' : 'Disembunyikan' }}
                            </span>
                        </div>

                        @if (auth()->user()->hasPermissionTo('content.update'))
                            <form method="POST" action="{{ route('admin.organization.members.update', [$unit, $period, $member]) }}" class="space-y-3 border-t border-[#edf1ed] pt-4">
                                @csrf
                                @method('PUT')

                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="member-name-{{ $member->id }}" class="mb-1 block text-xs font-bold text-slate-600">Nama Lengkap</label>
                                        <input id="member-name-{{ $member->id }}" name="name" value="{{ $member->name }}" required maxlength="255"
                                            class="min-h-10 w-full rounded-lg border border-slate-200 px-3 text-sm focus:border-leaf focus:outline-none">
                                    </div>

                                    <div>
                                        <label for="member-position-{{ $member->id }}" class="mb-1 block text-xs font-bold text-slate-600">Jabatan</label>
                                        <input id="member-position-{{ $member->id }}" name="position" value="{{ $member->position }}" required maxlength="255"
                                            class="min-h-10 w-full rounded-lg border border-slate-200 px-3 text-sm focus:border-leaf focus:outline-none">
                                    </div>

                                    <div>
                                        <label for="member-department-{{ $member->id }}" class="mb-1 block text-xs font-bold text-slate-600">Bidang / Departemen</label>
                                        <input id="member-department-{{ $member->id }}" name="department" value="{{ $member->department }}" maxlength="255"
                                            class="min-h-10 w-full rounded-lg border border-slate-200 px-3 text-sm focus:border-leaf focus:outline-none">
                                    </div>

                                    <div>
                                        <label for="member-order-{{ $member->id }}" class="mb-1 block text-xs font-bold text-slate-600">Urutan Tampil</label>
                                        <input id="member-order-{{ $member->id }}" name="sort_order" type="number" value="{{ $member->sort_order }}" min="0" max="9999" required
                                            class="min-h-10 w-full rounded-lg border border-slate-200 px-3 text-sm focus:border-leaf focus:outline-none">
                                    </div>
                                </div>

                                <input type="hidden" name="is_active" value="0">
                                <label class="flex items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="is_active" value="1" @checked($member->is_active) class="size-4 rounded border-slate-300 accent-[#236b4d]">
                                    Tampilkan anggota
                                </label>

                                <div class="flex justify-end">
                                    <button type="submit" class="rounded-lg bg-[#e9f2ec] px-4 py-2 text-xs font-bold text-forest hover:bg-[#dceadd]">
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        @endif

                        @if (auth()->user()->hasPermissionTo('content.delete'))
                            <div class="mt-3 flex justify-end">
                                <form method="POST" action="{{ route('admin.organization.members.destroy', [$unit, $period, $member]) }}"
                                    onsubmit="return confirm('Hapus anggota ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-50">
                                        Hapus Anggota
                                    </button>
                                </form>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="mt-5">
                {{ $members->links() }}
            </div>
        @endif
    </section>

    <div class="mt-6">
        <a href="{{ route('admin.organization.periods.index', $unit) }}"
            class="inline-flex min-h-10 items-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-600 hover:bg-slate-50">
            ← Kembali ke Periode
        </a>
    </div>

</x-admin.panel-layout>
@endsection
