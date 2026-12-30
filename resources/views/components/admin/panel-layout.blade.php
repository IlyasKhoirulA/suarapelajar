@props(['identity', 'pageTitle'])

@php
    $primaryNavigation = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'dashboard', 'permission' => 'dashboard.view'],
        ['label' => 'Berita', 'route' => 'admin.news.index', 'icon' => 'news', 'permission' => 'content.view'],
        ['label' => 'Artikel', 'route' => 'admin.articles.index', 'icon' => 'articles', 'permission' => 'content.view'],
        ['label' => 'Agenda', 'route' => 'admin.events.index', 'icon' => 'events', 'permission' => 'content.view'],
        ['label' => 'Galeri', 'route' => 'admin.gallery.index', 'icon' => 'gallery', 'permission' => 'content.view'],
    ];
@endphp

<div id="admin-shell" class="min-h-screen bg-[#f5f7f5]">
    <button id="admin-sidebar-overlay" type="button" class="fixed inset-0 z-30 hidden bg-[#07150f]/55 backdrop-blur-[2px] lg:hidden" aria-label="Tutup navigasi" aria-hidden="true" tabindex="-1"></button>

    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-white/10 bg-[#123d2d] text-white shadow-2xl shadow-forest/10 transition-[width,transform] duration-300 ease-out lg:translate-x-0">
        <div class="flex h-[76px] shrink-0 items-center justify-between border-b border-white/10 px-5">
            <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-3" aria-label="Dashboard SUARA PELAJAR">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl border border-white/15 bg-white/10 font-display text-xs font-extrabold">SP<span class="text-[#e7cd8f]">.</span></span>
                <span data-sidebar-label class="min-w-0">
                    <span class="block truncate font-display text-sm font-extrabold tracking-tight">SUARA PELAJAR</span>
                    <span class="mt-0.5 block text-[10px] font-medium tracking-wide text-white/55">PANEL ADMINISTRASI</span>
                </span>
            </a>
            <button id="admin-mobile-close" type="button" class="grid size-9 shrink-0 place-items-center rounded-lg text-white/70 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-[#e7cd8f] lg:hidden" aria-label="Tutup navigasi">
                <x-admin.icon name="close" class="h-5 w-5" />
            </button>
        </div>

        <nav class="admin-scrollbar flex-1 overflow-y-auto px-3 py-5" aria-label="Navigasi administrasi">
            <p data-sidebar-label class="px-3 pb-2 text-[10px] font-extrabold uppercase tracking-[.18em] text-white/40">Menu utama</p>
            <ul class="space-y-1">
                @foreach ($primaryNavigation as $item)
                    @can($item['permission'])
                        <li>
                            <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" @class([
                                'admin-nav-link group flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#e7cd8f]',
                                'bg-[#236648] text-white shadow-sm' => request()->routeIs($item['route']),
                                'text-white/70 hover:bg-white/10 hover:text-white' => ! request()->routeIs($item['route']),
                            ]) @if (request()->routeIs($item['route'])) aria-current="page" @endif>
                                <x-admin.icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                                <span data-sidebar-label class="truncate">{{ $item['label'] }}</span>
                                @if (request()->routeIs($item['route']))
                                    <span class="ml-auto h-1.5 w-1.5 rounded-full bg-[#e7cd8f]" aria-hidden="true"></span>
                                @endif
                            </a>
                        </li>
                    @endcan
                @endforeach
            </ul>

            <p data-sidebar-label class="mb-2 mt-8 px-3 text-[10px] font-extrabold uppercase tracking-[.18em] text-white/40">Pengelolaan</p>
            <ul class="space-y-1">
                @can('viewAny', \App\Models\OrganizationalUnit::class)
                    <li>
                        <a href="{{ route('admin.organization.profile') }}" title="Profil Organisasi" @class([
                            'admin-nav-link group flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#e7cd8f]',
                            'bg-[#236648] text-white shadow-sm' => request()->routeIs('admin.organization.*'),
                            'text-white/70 hover:bg-white/10 hover:text-white' => ! request()->routeIs('admin.organization.*'),
                        ]) @if (request()->routeIs('admin.organization.*')) aria-current="page" @endif>
                            <x-admin.icon name="organization" class="h-5 w-5 shrink-0" />
                            <span data-sidebar-label class="truncate">Profil Organisasi</span>
                        </a>
                    </li>
                @endcan

                @can('viewAny', \App\Models\Category::class)
                    <li>
                        <a href="{{ route('admin.news-categories.index') }}" title="Kategori Berita" @class([
                            'admin-nav-link group flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#e7cd8f]',
                            'bg-[#236648] text-white shadow-sm' => request()->routeIs('admin.news-categories.*'),
                            'text-white/70 hover:bg-white/10 hover:text-white' => ! request()->routeIs('admin.news-categories.*'),
                        ]) @if (request()->routeIs('admin.news-categories.*')) aria-current="page" @endif>
                            <x-admin.icon name="news" class="h-5 w-5 shrink-0" />
                            <span data-sidebar-label class="truncate">Kategori Berita</span>
                        </a>
                    </li>
                @endcan

                @can('viewAny', \App\Models\ArticleCategory::class)
                    <li>
                        <a href="{{ route('admin.article-categories.index') }}" title="Kategori Artikel" @class([
                            'admin-nav-link group flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#e7cd8f]',
                            'bg-[#236648] text-white shadow-sm' => request()->routeIs('admin.article-categories.*'),
                            'text-white/70 hover:bg-white/10 hover:text-white' => ! request()->routeIs('admin.article-categories.*'),
                        ]) @if (request()->routeIs('admin.article-categories.*')) aria-current="page" @endif>
                            <x-admin.icon name="articles" class="h-5 w-5 shrink-0" />
                            <span data-sidebar-label class="truncate">Kategori Artikel</span>
                        </a>
                    </li>
                @endcan

                @can('viewAny', \App\Models\ArticleType::class)
                    <li>
                        <a href="{{ route('admin.article-types.index') }}" title="Jenis Artikel" @class([
                            'admin-nav-link group flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#e7cd8f]',
                            'bg-[#236648] text-white shadow-sm' => request()->routeIs('admin.article-types.*'),
                            'text-white/70 hover:bg-white/10 hover:text-white' => ! request()->routeIs('admin.article-types.*'),
                        ]) @if (request()->routeIs('admin.article-types.*')) aria-current="page" @endif>
                            <x-admin.icon name="articles" class="h-5 w-5 shrink-0" />
                            <span data-sidebar-label class="truncate">Jenis Artikel</span>
                        </a>
                    </li>
                @endcan

                @can('users.manage')
                    <li>
                        <a href="{{ route('admin.users.index') }}" title="Pengguna" @class([
                            'admin-nav-link group flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#e7cd8f]',
                            'bg-[#236648] text-white shadow-sm' => request()->routeIs('admin.users.*'),
                            'text-white/70 hover:bg-white/10 hover:text-white' => ! request()->routeIs('admin.users.*'),
                        ]) @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                            <x-admin.icon name="users" class="h-5 w-5 shrink-0" />
                            <span data-sidebar-label class="truncate">Pengguna</span>
                        </a>
                    </li>
                @endcan
            </ul>
        </nav>

        <div class="shrink-0 border-t border-white/10 p-3">
            <div class="mb-3 flex items-center gap-3 rounded-xl bg-white/[.06] p-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-[#dceadd] text-xs font-extrabold text-forest">{{ $identity['initials'] }}</span>
                <span data-sidebar-label class="min-w-0 flex-1">
                    <span class="block truncate text-xs font-bold text-white">{{ $identity['name'] }}</span>
                    <span class="mt-0.5 block truncate text-[10px] text-white/55">{{ $identity['role'] }}</span>
                </span>
            </div>
            <button id="admin-sidebar-collapse" type="button" class="hidden min-h-10 w-full items-center justify-center gap-3 rounded-lg px-3 text-xs font-semibold text-white/60 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-[#e7cd8f] lg:flex" aria-label="Ciutkan sidebar" aria-expanded="true">
                <x-admin.icon name="chevron" class="h-4 w-4 shrink-0 transition-transform" />
                <span data-sidebar-label>Ciutkan menu</span>
            </button>
        </div>
    </aside>

    <div id="admin-main" class="min-h-screen transition-[margin] duration-300 ease-out lg:ml-72">
        <header class="sticky top-0 z-20 border-b border-[#e5ebe6] bg-white/95 backdrop-blur">
            <div class="flex min-h-[76px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button id="admin-mobile-open" type="button" class="grid size-10 shrink-0 place-items-center rounded-xl border border-slate-200 text-forest transition hover:bg-[#f4f7f4] focus:outline-none focus:ring-2 focus:ring-leaf lg:hidden" aria-label="Buka navigasi" aria-controls="admin-sidebar" aria-expanded="false">
                        <x-admin.icon name="menu" class="h-5 w-5" />
                    </button>
                    <button id="admin-desktop-toggle" type="button" class="hidden size-10 shrink-0 place-items-center rounded-xl text-slate-500 transition hover:bg-[#f4f7f4] hover:text-forest focus:outline-none focus:ring-2 focus:ring-leaf lg:grid" aria-label="Ciutkan sidebar" aria-controls="admin-sidebar" aria-expanded="true">
                        <x-admin.icon name="menu" class="h-5 w-5" />
                    </button>
                    <div class="min-w-0">
                        <nav class="mb-0.5 hidden items-center gap-2 text-[11px] text-slate-400 sm:flex" aria-label="Breadcrumb">
                            <span>Admin</span><span aria-hidden="true">/</span><span class="truncate text-leaf">{{ $pageTitle }}</span>
                        </nav>
                        <h1 class="truncate font-display text-lg font-extrabold tracking-tight text-forest sm:text-xl">{{ $pageTitle }}</h1>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <p class="max-w-48 truncate text-xs font-bold text-slate-700">{{ $identity['name'] }}</p>
                        <p class="max-w-48 truncate text-[10px] text-slate-500">{{ $identity['role'] }} <span class="text-slate-300">·</span> {{ $identity['unit'] }}</p>
                    </div>
                    <span class="grid size-10 place-items-center rounded-full border-2 border-white bg-[#dceadd] text-xs font-extrabold text-forest shadow-sm ring-1 ring-[#dceadd] sm:hidden" aria-label="{{ $identity['name'] }}">{{ $identity['initials'] }}</span>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3 text-xs font-bold text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-300" aria-label="Keluar dari dashboard">
                            <x-admin.icon name="logout" class="h-4 w-4" />
                            <span class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main id="main-content" class="mx-auto w-full max-w-[1600px] px-4 py-7 sm:px-6 sm:py-9 lg:px-8" tabindex="-1">
            {{ $slot }}
        </main>
    </div>
</div>
