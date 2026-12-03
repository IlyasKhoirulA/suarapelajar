@props(['name', 'class' => 'h-5 w-5'])

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('dashboard')
            <rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>
            @break
        @case('news')
            <path d="M5 4.5h12a2 2 0 0 1 2 2v13H5a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2Z"/><path d="M7.5 8h8M7.5 11.5h8M7.5 15h5"/><path d="M19 19.5h1a1 1 0 0 0 1-1v-12"/>
            @break
        @case('articles')
            <path d="M5 3.5h14v17H5a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2Z"/><path d="M7.5 8h9M7.5 11.5h9M7.5 15H14"/><path d="M7 3.5v-1"/>
            @break
        @case('events')
            <rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M7.5 3v4M16.5 3v4M3.5 9.5h17M8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01"/>
            @break
        @case('gallery')
            <rect x="3.5" y="4" width="17" height="16" rx="2"/><circle cx="9" cy="9" r="1.5"/><path d="m4 17 5-5 3.5 3 3-3 4.5 4.5"/>
            @break
        @case('organization')
            <path d="M4 20.5h16M6 20.5V8l6-4 6 4v12.5M9 10h.01M15 10h.01M9 13.5h.01M15 13.5h.01M10 20.5v-4h4v4"/>
            @break
        @case('users')
            <path d="M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20"/><circle cx="10" cy="8" r="3.5"/><path d="M16 4.8a3.5 3.5 0 0 1 0 6.7M17 15h1a3 3 0 0 1 3 3v2"/>
            @break
        @case('chevron')
            <path d="m9 18 6-6-6-6"/>
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18"/>
            @break
        @case('logout')
            <path d="M10 5H5v14h5M14 8l4 4-4 4M8 12h10"/>
            @break
        @case('spark')
            <path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3ZM19 16l.7 2.3L22 19l-2.3.7L19 22l-.7-2.3L16 19l2.3-.7L19 16Z"/>
            @break
        @default
            <circle cx="12" cy="12" r="8"/>
    @endswitch
</svg>
