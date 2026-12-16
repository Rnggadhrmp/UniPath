@props(['name'])
@php
    $initials = collect(preg_split('/\s+/u', $name ?? '', -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp
<span {{ $attributes->class('student-avatar') }} aria-hidden="true">
    @if (auth('student')->user()?->avatar_path)
        <img data-student-photo src="{{ route('portal.profile.photo') }}" alt="">
    @endif
    @if ($initials !== '')
        {{ $initials }}
    @else
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
            <circle cx="12" cy="8" r="3.5"/>
            <path d="M5 20v-1a7 7 0 0 1 14 0v1"/>
        </svg>
    @endif
</span>
