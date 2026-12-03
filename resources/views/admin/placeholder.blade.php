@extends('layouts.admin')

@section('title', $pageTitle . ' — Admin SUARA PELAJAR')

@section('content')
<x-admin.panel-layout :identity="$identity" :page-title="$pageTitle">
    <section class="mb-7">
        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">Panel administrasi</p>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">{{ $description }}</p>
    </section>

    <x-admin.empty-state
        title="Fitur belum tersedia"
        :description="$notice"
        icon="spark"
    />
</x-admin.panel-layout>
@endsection
