@php
    $studentName = \Illuminate\Support\Str::squish($portalUser->name ?? '');
@endphp

<details class="portal-nav-group portal-account-nav" data-portal-disclosure>
    <summary @class(['portal-nav-current' => request()->routeIs('portal.profile.show')]) aria-label="Menu akun mahasiswa">
        <x-portal.student-avatar :name="$studentName" />
    </summary>
    <div class="portal-nav-panel portal-account-panel">
        <div class="portal-account-identity">
            <x-portal.student-avatar :name="$studentName" />
            <strong>{{ $studentName !== '' ? $studentName : 'Mahasiswa' }}</strong>
            <span>Akun mahasiswa</span>
        </div>
        <a href="{{ route('portal.profile.show') }}" @if (request()->routeIs('portal.profile.show')) aria-current="page" @endif>
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            Akun saya
            @include('portal.events.partials.icon', ['name' => 'arrow-right'])
        </a>
        <form method="post" action="{{ route('portal.logout') }}">
            @csrf
            <button class="portal-nav-button portal-account-logout" type="submit">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M10 4H4v16h6M8 12h13m-5-5 5 5-5 5"/></svg>
                Keluar
            </button>
        </form>
    </div>
</details>
