@extends('layouts.admin')

@section('title', $pageTitle.' — SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    <div class="mb-6">
        <nav aria-label="Breadcrumb halaman" class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
            <a href="{{ route('admin.dashboard') }}" class="transition hover:text-leaf focus:outline-none focus:underline">Dashboard</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('admin.articles.index') }}" class="transition hover:text-leaf focus:outline-none focus:underline">Artikel</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route($definition['routePrefix'].'.index') }}" class="transition hover:text-leaf focus:outline-none focus:underline">{{ $definition['title'] }}</a>
            <span aria-hidden="true">/</span>
            <span class="font-bold text-leaf" aria-current="page">{{ $record->exists ? 'Edit' : 'Tambah' }}</span>
        </nav>
        <h2 class="font-display text-2xl font-extrabold tracking-[-.035em] text-forest">{{ $pageTitle }}</h2>
        <p class="mt-2 text-sm text-slate-500">Lengkapi nama dan pengaturan {{ strtolower($definition['singular']) }}.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-bold">Periksa kembali isian berikut.</p>
            <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $formAction }}" class="max-w-3xl rounded-2xl border border-[#e5ebe6] bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @if ($method !== 'POST') @method($method) @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="mb-1.5 block text-xs font-bold text-slate-600">Nama <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="name" name="name" type="text" required maxlength="255" value="{{ old('name', $record->name) }}" class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="name-error">
                @error('name')<p id="name-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <label for="slug" class="mb-1.5 block text-xs font-bold text-slate-600">Slug</label>
                <input id="slug" name="slug" type="text" maxlength="255" value="{{ old('slug', $record->slug) }}" placeholder="Dibuat otomatis dari nama jika dikosongkan" class="min-h-11 w-full rounded-xl border border-slate-200 px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="slug-help slug-error">
                <p id="slug-help" class="mt-1.5 text-xs text-slate-400">Slug harus unik di seluruh kategori atau jenis artikel.</p>
                @error('slug')<p id="slug-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="mb-1.5 block text-xs font-bold text-slate-600">Deskripsi <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="description" name="description" rows="4" maxlength="5000" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15">{{ old('description', $record->description) }}</textarea>
                @error('description')<p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            @if ($canChooseUnit)
                <div class="sm:col-span-2">
                    <label for="organizational_unit_id" class="mb-1.5 block text-xs font-bold text-slate-600">Cakupan unit</label>
                    <select id="organizational_unit_id" name="organizational_unit_id" class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm outline-none transition focus:border-leaf focus:ring-2 focus:ring-leaf/15" aria-describedby="unit-error">
                        <option value="" @selected(old('organizational_unit_id', $record->organizational_unit_id) === null)>Global</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected((string) old('organizational_unit_id', $record->organizational_unit_id) === (string) $unit->id)>{{ $unit->name }} ({{ strtoupper($unit->type) }})</option>
                        @endforeach
                    </select>
                    @error('organizational_unit_id')<p id="unit-error" class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                </div>
            @else
                <div class="sm:col-span-2 rounded-xl border border-[#e5ebe6] bg-[#f8faf8] px-4 py-3 text-xs text-slate-600">
                    Unit pengelola: <span class="font-bold text-forest">{{ $identity['unit'] }}</span>
                </div>
            @endif

            <div class="sm:col-span-2">
                <input type="hidden" name="is_active" value="0">
                <label for="is_active" class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-slate-700">
                    <input id="is_active" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $record->exists ? $record->is_active : true)) class="size-4 rounded border-slate-300 text-leaf focus:ring-leaf">
                    Aktif dan tersedia untuk penugasan baru
                </label>
            </div>
        </div>

        <div class="mt-7 flex flex-col-reverse gap-2 border-t border-[#edf1ed] pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route($definition['routePrefix'].'.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-bold text-slate-600 transition hover:bg-slate-50">Batal</a>
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-forest px-5 text-sm font-bold text-white transition hover:bg-[#1d6043] focus:outline-none focus:ring-2 focus:ring-leaf focus:ring-offset-2">Simpan</button>
        </div>
    </form>
</x-admin.panel-layout>
@endsection
