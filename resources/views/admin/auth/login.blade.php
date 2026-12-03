@extends('layouts.admin')

@section('title', 'Masuk Admin — SUARA PELAJAR')

@section('content')
<main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">
    <section class="grid w-full max-w-5xl overflow-hidden rounded-3xl bg-white shadow-xl shadow-[#123d2d]/10 lg:min-h-[600px] lg:grid-cols-[1.05fr_.95fr]">
        <div class="relative hidden flex-col justify-between overflow-hidden bg-forest p-10 text-white lg:flex">
            <div class="absolute -right-24 -top-24 size-80 rounded-full border border-white/10"></div>
            <div class="absolute -bottom-36 -left-20 size-96 rounded-full border border-[#caa65a]/30"></div>
            <a href="{{ route('home') }}" class="relative inline-flex items-center gap-3" aria-label="Kembali ke situs SUARA PELAJAR">
                <span class="grid size-12 place-items-center rounded-xl border border-white/20 font-display text-sm font-extrabold">SP<span class="text-gold">.</span></span>
                <span class="font-display text-lg font-extrabold tracking-tight">SUARA PELAJAR</span>
            </a>
            <div class="relative max-w-md">
                <p class="text-xs font-bold uppercase tracking-[.2em] text-[#e7cd8f]">Panel administrasi</p>
                <h1 class="mt-4 font-display text-4xl font-extrabold leading-tight tracking-[-.04em]">Ruang kerja untuk menggerakkan informasi.</h1>
                <p class="mt-5 text-sm leading-7 text-white/70">Dashboard pengelolaan SUARA PELAJAR PC IPNU Kabupaten Bandung Barat.</p>
            </div>
            <p class="relative text-xs text-white/50">Akses khusus pengelola yang berwenang.</p>
        </div>

        <div class="flex items-center px-6 py-10 sm:px-12 lg:px-14">
            <div class="mx-auto w-full max-w-md">
                <a href="{{ route('home') }}" class="mb-10 inline-flex items-center gap-3 lg:hidden" aria-label="Kembali ke situs SUARA PELAJAR">
                    <span class="grid size-11 place-items-center rounded-xl bg-forest font-display text-sm font-extrabold text-white">SP<span class="text-gold">.</span></span>
                    <span class="font-display font-extrabold tracking-tight text-forest">SUARA PELAJAR</span>
                </a>
                <p class="text-xs font-extrabold uppercase tracking-[.16em] text-leaf">Admin PC</p>
                <h2 class="mt-2 font-display text-3xl font-extrabold tracking-[-.04em] text-forest">Masuk ke dashboard</h2>
                <p class="mt-2 text-sm leading-6 text-slate-500">Gunakan akun administrator yang telah disiapkan.</p>

                @if (session('status'))
                    <div role="status" class="mt-6 rounded-xl border border-[#cbded0] bg-[#f0f7f1] px-4 py-3 text-sm text-forest">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <p>{{ $errors->first() }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" class="mt-8 space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-leaf focus:ring-4 focus:ring-[#1c704b]/10" placeholder="nama@organisasi.id" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                    </div>
                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Kata sandi</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" autocomplete="current-password" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 pr-24 text-sm outline-none transition placeholder:text-slate-400 focus:border-leaf focus:ring-4 focus:ring-[#1c704b]/10" placeholder="Masukkan kata sandi" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}">
                            <button type="button" id="toggle-password" class="absolute inset-y-0 right-3 my-auto rounded-md px-2 text-xs font-bold text-leaf hover:text-forest focus:outline-none focus:ring-2 focus:ring-leaf" aria-controls="password" aria-pressed="false">Tampilkan</button>
                        </div>
                    </div>
                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-forest px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-leaf focus:outline-none focus:ring-4 focus:ring-[#1c704b]/20">Masuk dengan aman</button>
                </form>

                <p class="mt-8 text-center text-xs leading-5 text-slate-400">Halaman ini hanya untuk administrator resmi SUARA PELAJAR.</p>
            </div>
        </div>
    </section>
</main>
<script>
    document.querySelector('#toggle-password')?.addEventListener('click', (event) => {
        const input = document.querySelector('#password');
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        event.currentTarget.textContent = visible ? 'Sembunyikan' : 'Tampilkan';
        event.currentTarget.setAttribute('aria-pressed', String(visible));
    });
</script>
@endsection
