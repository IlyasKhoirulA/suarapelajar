@extends('layouts.app')

@section('title', 'Profil — SUARA PELAJAR')

@section('content')
<main id="main-content">

    {{-- HERO PROFIL --}}
    <section class="border-b border-[#e8eee8] bg-[#f5f7f4]">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">
            <nav aria-label="Breadcrumb" class="mb-5 text-xs font-medium text-slate-500">
                <a href="{{ route('home') }}" class="hover:text-leaf">Beranda</a>
                <span class="mx-2 text-slate-300">/</span>
                <span class="text-forest">Profil</span>
            </nav>

            <p class="eyebrow">Tentang organisasi</p>
            <h1 class="section-title mt-2 text-forest">
                PC IPNU Kabupaten Bandung Barat
            </h1>

            <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600">
                Ikatan Pelajar Nahdlatul Ulama merupakan wadah perjuangan
                pelajar Nahdlatul Ulama dalam mengembangkan nilai keislaman,
                kebangsaan, keilmuan, kekaderan, dan keterpelajaran.
            </p>
        </div>
    </section>

    {{-- PENGENALAN ORGANISASI --}}
    <section class="mx-auto grid max-w-7xl gap-10 px-5 py-12 sm:px-8 sm:py-16 lg:grid-cols-2 lg:items-center lg:gap-16">

        <img
            src="https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&w=1200&q=85"
            alt="Ilustrasi kebersamaan dan kolaborasi pelajar"
            class="aspect-[1.35] w-full rounded-2xl object-cover"
            fetchpriority="high"
        >

        <div>
            <p class="eyebrow">Profil organisasi</p>

            <h2 class="section-title mt-2 text-forest">
                Ruang bertumbuh dan berkhidmat
            </h2>

            <p class="mt-5 text-base leading-8 text-slate-600">
                Pimpinan Cabang Ikatan Pelajar Nahdlatul Ulama (PC IPNU)
                Kabupaten Bandung Barat merupakan bagian dari organisasi
                Ikatan Pelajar Nahdlatul Ulama, wadah perjuangan pelajar
                Nahdlatul Ulama yang berorientasi pada pengembangan nilai
                keislaman, kebangsaan, keilmuan, kekaderan, dan keterpelajaran.
            </p>

            <p class="mt-4 text-base leading-8 text-slate-600">
                IPNU hadir sebagai ruang bagi pelajar dan santri untuk
                mengembangkan potensi diri, memperluas wawasan, membangun
                karakter, serta menumbuhkan kepedulian terhadap lingkungan
                sosial dan masyarakat.
            </p>

            <p class="mt-4 text-base leading-8 text-slate-600">
                Sebagai bagian dari Nahdlatul Ulama, IPNU menjalankan peran
                pengkaderan dan pengembangan pelajar dengan berlandaskan
                ajaran Islam Ahlussunnah wal Jamaah An-Nahdliyah serta
                menjunjung tinggi nilai kebangsaan dan semangat pengabdian.
            </p>

            <p class="mt-4 text-base leading-8 text-slate-600">
                Melalui gerakan organisasi dan pengembangan kapasitas pelajar,
                PC IPNU Kabupaten Bandung Barat diharapkan menjadi ruang
                bertumbuh bagi generasi muda yang berilmu, berakhlak,
                berkarakter, dan siap memberikan kontribusi bagi agama,
                masyarakat, bangsa, dan negara.
            </p>
        </div>
    </section>

    {{-- VISI DAN MISI --}}
    <section class="bg-[#f5f7f4]">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">

            <div class="mb-8">
                <p class="eyebrow">Arah organisasi</p>
                <h2 class="section-title mt-2 text-forest">Visi dan misi IPNU</h2>
                <p class="mt-2 max-w-2xl text-sm leading-7 text-slate-500">
                    Visi dan misi sebagai arah perjuangan dalam membentuk
                    pelajar yang bertakwa, berakhlak, berilmu, dan bertanggung jawab.
                </p>
            </div>

            <div class="grid gap-5 md:grid-cols-2">

                <article class="rounded-2xl border border-[#e7ece7] bg-white p-6 sm:p-8">
                    <span class="text-xs font-extrabold uppercase tracking-[.15em] text-gold">
                        Visi
                    </span>

                    <h3 class="mt-3 font-display text-xl font-bold text-forest">
                        Terwujudnya Pelajar Bangsa yang Bertakwa dan Berilmu
                    </h3>

                    <p class="mt-3 text-sm leading-7 text-slate-600">
                        Terwujudnya pelajar-pelajar bangsa yang bertakwa kepada
                        Allah SWT, berakhlakul karimah, menguasai ilmu pengetahuan
                        dan teknologi, memiliki kesadaran dan tanggung jawab
                        terhadap terwujudnya tatanan masyarakat yang berkeadilan
                        dan demokratis atas dasar ajaran Islam Ahlussunnah wal Jamaah.
                    </p>
                </article>

                <article class="rounded-2xl border border-[#e7ece7] bg-white p-6 sm:p-8">
                    <span class="text-xs font-extrabold uppercase tracking-[.15em] text-gold">
                        Misi
                    </span>

                    <h3 class="mt-3 font-display text-xl font-bold text-forest">
                        Membangun Pelajar yang Berkualitas
                    </h3>

                    <ol class="mt-4 space-y-4 text-sm leading-7 text-slate-600">
                        <li class="flex gap-3">
                            <span class="font-bold text-leaf">01.</span>
                            <span>
                                Mendorong para pelajar bangsa untuk taat dalam
                                menjalankan perintah dan menjauhi segala larangan
                                yang termaktub dalam ajaran Islam.
                            </span>
                        </li>

                        <li class="flex gap-3">
                            <span class="font-bold text-leaf">02.</span>
                            <span>
                                Membentuk karakter pelajar bangsa yang santun
                                dalam bertindak, jujur dalam berperilaku, jernih
                                dan objektif dalam berpikir, serta memiliki
                                gagasan yang inovatif.
                            </span>
                        </li>

                        <li class="flex gap-3">
                            <span class="font-bold text-leaf">03.</span>
                            <span>
                                Mendorong pemanfaatan dan pengembangan ilmu
                                pengetahuan dan teknologi sebagai media
                                pengembangan potensi dan peningkatan sumber
                                daya manusia pelajar.
                            </span>
                        </li>

                        <li class="flex gap-3">
                            <span class="font-bold text-leaf">04.</span>
                            <span>
                                Mewujudkan kader pemimpin bangsa yang profesional,
                                jujur, dan bertanggung jawab yang dilandasi oleh
                                nilai ajaran Islam Ahlussunnah wal Jamaah.
                            </span>
                        </li>
                    </ol>
                </article>

            </div>
        </div>
    </section>

    {{-- HAKIKAT DAN FUNGSI --}}
    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">

        <div class="mb-8 max-w-3xl">
            <p class="eyebrow">Jati diri organisasi</p>
            <h2 class="section-title mt-2 text-forest">
                Hakikat dan fungsi IPNU
            </h2>

            <p class="mt-3 text-sm leading-7 text-slate-600">
                IPNU merupakan wadah perjuangan pelajar NU untuk
                menyosialisasikan komitmen nilai-nilai keislaman, kebangsaan,
                keilmuan, kekaderan, dan keterpelajaran. Organisasi ini menjadi
                ruang penggalian serta pembinaan kemampuan anggota agar mampu
                mengamalkan kerja nyata di tengah masyarakat.
            </p>
        </div>

        <div class="grid gap-5 md:grid-cols-3">

            <article class="rounded-2xl border border-[#e7ece7] bg-white p-6">
                <div class="mb-4 flex size-11 items-center justify-center rounded-xl bg-[#edf4ed]">
                    <span class="font-display text-lg font-bold text-forest">01</span>
                </div>

                <h3 class="font-display text-lg font-bold text-forest">
                    Kader Aqidah
                </h3>

                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Menjadi wadah berkumpulnya pelajar NU untuk memperkuat
                    keyakinan, pemahaman, dan pengamalan ajaran Islam
                    Ahlussunnah wal Jamaah An-Nahdliyah.
                </p>
            </article>

            <article class="rounded-2xl border border-[#e7ece7] bg-white p-6">
                <div class="mb-4 flex size-11 items-center justify-center rounded-xl bg-[#edf4ed]">
                    <span class="font-display text-lg font-bold text-forest">02</span>
                </div>

                <h3 class="font-display text-lg font-bold text-forest">
                    Kader Ilmu
                </h3>

                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Menjadi ruang pengembangan pengetahuan, wawasan,
                    kemampuan berpikir, dan potensi pelajar melalui
                    pembelajaran yang berkelanjutan.
                </p>
            </article>

            <article class="rounded-2xl border border-[#e7ece7] bg-white p-6">
                <div class="mb-4 flex size-11 items-center justify-center rounded-xl bg-[#edf4ed]">
                    <span class="font-display text-lg font-bold text-forest">03</span>
                </div>

                <h3 class="font-display text-lg font-bold text-forest">
                    Kader Organisasi
                </h3>

                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Menjadi wadah pembentukan kader yang memahami
                    organisasi, memiliki jiwa kepemimpinan, serta
                    mampu menjalankan tanggung jawab dan pengabdian.
                </p>
            </article>

        </div>
    </section>

    {{-- NILAI PERJUANGAN --}}
    <section class="bg-[#f5f7f4]">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">

            <div class="mb-8 max-w-3xl">
                <p class="eyebrow">Landasan berorganisasi</p>
                <h2 class="section-title mt-2 text-forest">
                    Nilai perjuangan IPNU
                </h2>
                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Gerakan organisasi dijalankan dengan nilai persaudaraan,
                    amanah, pengabdian, dan semangat pembelajaran untuk
                    mendorong kemajuan organisasi.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

                <article class="rounded-xl border border-[#e7ece7] bg-white p-5">
                    <h3 class="font-display font-bold text-forest">Ukhuwah</h3>
                    <p class="mt-2 text-sm leading-7 text-slate-600">
                        Memperkuat persaudaraan, solidaritas, saling menghormati,
                        dan menjaga kebersamaan dalam keberagaman.
                    </p>
                </article>

                <article class="rounded-xl border border-[#e7ece7] bg-white p-5">
                    <h3 class="font-display font-bold text-forest">Amanah</h3>
                    <p class="mt-2 text-sm leading-7 text-slate-600">
                        Menumbuhkan sikap dapat dipercaya, jujur, bertanggung
                        jawab, dan menepati komitmen organisasi.
                    </p>
                </article>

                <article class="rounded-xl border border-[#e7ece7] bg-white p-5">
                    <h3 class="font-display font-bold text-forest">Khidmah</h3>
                    <p class="mt-2 text-sm leading-7 text-slate-600">
                        Menjalankan organisasi dengan semangat pengabdian
                        kepada IPNU, umat, bangsa, dan kemanusiaan.
                    </p>
                </article>

                <article class="rounded-xl border border-[#e7ece7] bg-white p-5">
                    <h3 class="font-display font-bold text-forest">Kolaborasi</h3>
                    <p class="mt-2 text-sm leading-7 text-slate-600">
                        Terbuka untuk bekerja sama dan membangun kekuatan
                        bersama dengan tetap menjaga prinsip serta nilai IPNU.
                    </p>
                </article>

                <article class="rounded-xl border border-[#e7ece7] bg-white p-5">
                    <h3 class="font-display font-bold text-forest">
                        Keterpimpinan Organisasi
                    </h3>
                    <p class="mt-2 text-sm leading-7 text-slate-600">
                        Membangun disiplin, kekompakan, ketertiban, dan
                        tata kelola organisasi yang sistematis.
                    </p>
                </article>

                <article class="rounded-xl border border-[#e7ece7] bg-white p-5">
                    <h3 class="font-display font-bold text-forest">
                        Kritik dan Otokritik
                    </h3>
                    <p class="mt-2 text-sm leading-7 text-slate-600">
                        Membiasakan saling mengoreksi dan introspeksi
                        dengan semangat persaudaraan demi perbaikan organisasi.
                    </p>
                </article>

                <article class="rounded-xl border border-[#e7ece7] bg-white p-5 sm:col-span-2 lg:col-span-3">
                    <h3 class="font-display font-bold text-forest">
                        Learning Organization
                    </h3>
                    <p class="mt-2 text-sm leading-7 text-slate-600">
                        Mendorong anggota dan kader untuk terus belajar,
                        mengembangkan pemikiran, perilaku, mental, dan karakter.
                        Proses pembelajaran serta kerja sama dijalankan melalui
                        sistem yang transparan, akuntabel, dan profesional.
                    </p>
                </article>

            </div>
        </div>
    </section>

    {{-- STRUKTUR KEPENGURUSAN: TETAP DINAMIS DARI CMS --}}
    <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16">
        <div class="grid gap-8 lg:grid-cols-[.8fr_1.2fr]">

            <div>
                <p class="eyebrow">Kepengurusan</p>
                <h2 class="section-title mt-2 text-forest">
                    Struktur organisasi
                </h2>

                @if ($period)
                    <p class="mt-3 text-sm leading-7 text-slate-600">
                        Susunan pengurus {{ $unit->name }}
                        periode {{ $period->name }}.
                    </p>
                @else
                    <p class="mt-3 text-sm leading-7 text-slate-600">
                        Data kepengurusan aktif belum tersedia.
                    </p>
                @endif
            </div>

            <div>
                @if ($period && $members->isNotEmpty())

                    <div class="mb-5 rounded-xl border border-[#e7ece7] bg-[#f8faf8] p-5">
                        <p class="text-xs font-bold uppercase tracking-wider text-leaf">
                            Periode kepengurusan aktif
                        </p>

                        <h3 class="mt-2 font-display text-lg font-bold text-forest">
                            {{ $period->name }}
                        </h3>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($members as $member)
                            <article class="rounded-xl border border-[#e7ece7] bg-white p-5">

                                <p class="text-xs font-bold uppercase tracking-wider text-leaf">
                                    {{ $member->position }}
                                </p>

                                <h3 class="mt-2 font-display font-bold text-forest">
                                    {{ $member->name }}
                                </h3>

                                @if ($member->department)
                                    <p class="mt-1 text-xs leading-5 text-slate-500">
                                        {{ $member->department }}
                                    </p>
                                @endif

                            </article>
                        @endforeach
                    </div>

                @elseif ($period)

                    <div class="rounded-xl border border-dashed border-[#cbd8cc] bg-[#f8faf8] p-5">
                        <p class="font-display font-bold text-forest">
                            Belum ada data pengurus
                        </p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">
                            Data pengurus untuk periode ini belum ditambahkan.
                        </p>
                    </div>

                @else

                    <div class="rounded-xl border border-dashed border-[#cbd8cc] bg-[#f8faf8] p-5">
                        <p class="font-display font-bold text-forest">
                            Belum ada periode aktif
                        </p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">
                            Informasi kepengurusan akan ditampilkan setelah
                            periode diaktifkan.
                        </p>
                    </div>

                @endif
            </div>

        </div>
    </section>

</main>
@endsection
