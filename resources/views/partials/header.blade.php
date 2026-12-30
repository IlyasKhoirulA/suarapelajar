<div class="bg-forest text-white">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-2 text-[11px] sm:px-8">
        <p class="font-semibold tracking-wide">
            PC IPNU Kabupaten Bandung Barat
        </p>

        <p class="hidden text-white/75 sm:block">
            Belajar, Berjuang, Bertaqwa
        </p>

        <a
            href="{{ route('profile') }}"
            class="font-semibold text-[#e7cd8f] hover:text-white"
        >
            Tentang kami
            <span aria-hidden="true">↗</span>
        </a>
    </div>
</div>

<header class="sticky top-0 z-40 border-b border-[#e9eee9] bg-white/95 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8">

        {{-- Logo dan identitas website --}}
        <a
            href="{{ route('home') }}"
            class="flex items-center gap-3"
            aria-label="SUARA PELAJAR, beranda"
        >
            <img
                src="{{ asset('images/LOGO_IPNU.png') }}"
                alt="Logo Ikatan Pelajar Nahdlatul Ulama"
                class="size-11 object-contain"
            >

            <span>
                <span class="block font-display text-[17px] font-extrabold leading-tight tracking-[-.04em] text-forest">
                    SUARA PELAJAR
                </span>

                <span class="mt-1 hidden text-[10px] text-slate-500 sm:block">
                    Ruang Informasi, Inspirasi, dan Aspirasi Pelajar.
                </span>
            </span>
        </a>

        {{-- Tombol menu mobile --}}
        <button
            id="menu-toggle"
            type="button"
            class="grid size-10 place-items-center rounded-lg border border-slate-200 text-forest md:hidden"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
            aria-controls="main-navigation"
        >
            <svg
                class="size-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                aria-hidden="true"
            >
                <path d="M4 7h16M4 12h16M4 17h16" />
            </svg>
        </button>

        {{-- Navigasi utama --}}
        <nav
            id="main-navigation"
            class="absolute left-0 right-0 top-full hidden border-b border-slate-100 bg-white px-5 py-4 shadow-lg md:static md:block md:border-0 md:bg-transparent md:p-0 md:shadow-none"
            aria-label="Navigasi utama"
        >
            <ul class="flex flex-col gap-1 md:flex-row md:items-center md:gap-7">

                @foreach (
                    [
                        ['Beranda', 'home'],
                        ['Berita', 'news.index'],
                        ['Artikel', 'articles.index'],
                        ['Agenda', 'events.index'],
                        ['Galeri', 'gallery'],
                        ['Profil', 'profile'],
                    ] as [$label, $routeName]
                )
                    <li>
                        <a
                            class="nav-link inline-block py-2 text-sm font-semibold {{ request()->routeIs($routeName) || ($routeName === 'news.index' && request()->routeIs('news.show')) || ($routeName === 'articles.index' && request()->routeIs('articles.show')) || ($routeName === 'events.index' && request()->routeIs('events.show')) ? 'text-leaf' : 'text-slate-600 hover:text-forest' }}"
                            href="{{ route($routeName) }}"
                        >
                            {{ $label }}
                        </a>
                    </li>
                @endforeach

                <li class="pt-2 md:pt-0">
                    <a
                        href="{{ route('news.index') }}"
                        class="inline-flex items-center gap-2 rounded-lg bg-forest px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-leaf"
                    >
                        Jelajahi
                        <span aria-hidden="true">↗</span>
                    </a>
                </li>

            </ul>
        </nav>

    </div>
</header>
