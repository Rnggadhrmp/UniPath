@php
    $studentName = \Illuminate\Support\Str::squish($portalUser->name ?? '');
    $initials = collect(preg_split('/\s+/u', $studentName, -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

<details class="portal-nav-group portal-account-nav" data-portal-disclosure>
    <summary @class(['portal-nav-current' => request()->routeIs('portal.account')]) aria-label="Menu akun mahasiswa">
        @if ($initials !== '')
            <span aria-hidden="true">{{ $initials }}</span>
        @else
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                <circle cx="12" cy="8" r="3.5"/>
                <path d="M5 20v-1a7 7 0 0 1 14 0v1"/>
            </svg>
        @endif
    </summary>
    <div class="portal-nav-panel portal-account-panel">
        <div class="portal-account-identity">
            <strong>{{ $studentName !== '' ? $studentName : 'Mahasiswa' }}</strong>
            <span>Akun mahasiswa</span>
        </div>
        <a href="{{ route('portal.account') }}" @if (request()->routeIs('portal.account')) aria-current="page" @endif>Akun saya</a>
        <form method="post" action="{{ route('portal.logout') }}">
            @csrf
            <button class="portal-nav-button portal-account-logout" type="submit">Keluar</button>
        </form>
    </div>
</details>
