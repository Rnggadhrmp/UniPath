@props(['href', 'label'])

<a class="portal-filter-reset" href="{{ $href }}" aria-label="{{ $label }}">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M3 10a9 9 0 1 1 2.6 8.4M3 4v6h6"/>
    </svg>
    <span class="portal-filter-reset-tip" aria-hidden="true">{{ $label }}</span>
</a>
