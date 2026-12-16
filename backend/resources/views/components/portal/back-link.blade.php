@props(['href'])

<a class="portal-back" href="{{ $href }}">
    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 12H4m7-7-7 7 7 7"/>
    </svg>
    <span>{{ $slot }}</span>
</a>
