<svg class="{{ $class ?? 'admin-icon' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('overview')
            <path d="M3.5 4h7v7h-7zM13.5 4h7v7h-7zM3.5 14h7v6h-7zM13.5 14h7v6h-7z"/>
            @break
        @case('building')
            <path d="M3 20h18M5 20V5l9-2v17M14 8h5v12M8 8h3m-3 4h3m-3 4h3"/>
            @break
        @case('floor')
            <path d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5m-18 4 9 5 9-5"/>
            @break
        @case('room')
            <path d="M4 21h16M7 21V4h10v17m-3-8v1"/>
            @break
        @case('qr')
            <path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h3v3h3v3m-6 0v-2m6-4h.01"/>
            @break
        @case('calendar')
            <rect x="4" y="6" width="16" height="14" rx="2"/>
            <path d="M8 4v4m8-4v4M4 11h16m-11 4h2m2 0h2"/>
            @break
        @case('lost-found')
            <path d="M4 8.5 12 4l8 4.5v10l-8 4-8-4v-10Z"/>
            <path d="m4.5 8.5 7.5 4 7.5-4M12 12.5v9M8 6.2l8 4.3"/>
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18"/>
            @break
        @case('arrow')
            <path d="M4 12h15m-5-5 5 5-5 5"/>
            @break
    @endswitch
</svg>
