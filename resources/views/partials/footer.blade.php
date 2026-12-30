<footer id="footer" class="bg-[#102f24] text-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-5 py-12 sm:px-8 sm:py-14 md:grid-cols-[1.5fr_.8fr_1fr]">

        {{-- Identitas SUARA PELAJAR --}}
        <div>
            <a
                href="{{ route('home') }}"
                class="inline-flex items-center gap-3"
            >
                <img
                    src="{{ asset('images/LOGO_IPNU.png') }}"
                    alt="Logo Ikatan Pelajar Nahdlatul Ulama"
                    class="size-11 object-contain"
                >

                <span class="font-display font-extrabold tracking-[-.03em]">
                    SUARA PELAJAR
                </span>
            </a>

            <p class="mt-4 max-w-sm text-sm leading-7 text-white/65">
                Ruang informasi, inspirasi, dan aspirasi pelajar
                PC IPNU Kabupaten Bandung Barat.
            </p>

            <p class="mt-3 text-xs text-white/45">
                Media informasi organisasi.
                Konten profil dan kontak resmi akan dilengkapi
                setelah terverifikasi.
            </p>
        </div>

        {{-- Navigasi Cepat --}}
        <div>
            <h2 class="text-xs font-bold uppercase tracking-[.15em] text-[#e7cd8f]">
                Navigasi cepat
            </h2>

            <ul class="mt-4 grid grid-cols-2 gap-x-5 gap-y-3 text-sm text-white/70">
                <li>
                    <a href="{{ route('news.index') }}" class="hover:text-white">
                        Berita
                    </a>
                </li>

                <li>
                    <a href="{{ route('articles.index') }}" class="hover:text-white">
                        Artikel
                    </a>
                </li>

                <li>
                    <a href="{{ route('events.index') }}" class="hover:text-white">
                        Agenda
                    </a>
                </li>

                <li>
                    <a href="{{ route('gallery') }}" class="hover:text-white">
                        Galeri
                    </a>
                </li>

                <li>
                    <a href="{{ route('profile') }}" class="hover:text-white">
                        Profil
                    </a>
                </li>
            </ul>
        </div>

        {{-- Kontak dan Media Sosial --}}
        <div>
            <h2 class="text-xs font-bold uppercase tracking-[.15em] text-[#e7cd8f]">
                Kontak & media
            </h2>

            <p class="mt-4 text-sm leading-6 text-white/65">
                Informasi kontak resmi akan dicantumkan
                setelah dikonfirmasi.
            </p>

            <div class="mt-4 flex flex-wrap gap-2">
                <span class="rounded-full border border-white/20 px-3 py-1.5 text-[11px] text-white/60">
                    Instagram — menyusul
                </span>

                <span class="rounded-full border border-white/20 px-3 py-1.5 text-[11px] text-white/60">
                    Kontak — menyusul
                </span>
            </div>
        </div>

    </div>

    {{-- Copyright --}}
    <div class="border-t border-white/10">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-5 text-xs text-white/45 sm:flex-row sm:items-center sm:justify-between sm:px-8">

            <p>
                © {{ date('Y') }} SUARA PELAJAR ·
                PC IPNU Kabupaten Bandung Barat
            </p>

            <p>
                Dibuat untuk ruang tumbuh pelajar.
            </p>

        </div>
    </div>
</footer>
