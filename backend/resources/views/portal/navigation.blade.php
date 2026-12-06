@php
    $campusLinks = [
        ['Beranda', 'portal.home', 'portal.home'],
        ['Lokasi', 'portal.locations.index', 'portal.locations.*'],
        ['Agenda', 'portal.events.index', 'portal.events.*'],
        ['Asisten Kampus', 'portal.assistant.index', 'portal.assistant.*'],
        ['Barang hilang', 'portal.lost-found.index', 'portal.lost-found.show'],
    ];
    $studentLinks = [
        ['Cari ruang', 'portal.classrooms.index', 'portal.classrooms.index'],
        ['Riwayat laporan', 'portal.reports.index', 'portal.reports.*'],
        ['Riwayat reservasi', 'portal.reservations.index', 'portal.reservations.*'],
        ['Laporan barang saya', 'portal.lost-found.mine', ['portal.lost-found.mine*', 'portal.lost-found.lost.*', 'portal.lost-found.found.*']],
        ['Klaim barang saya', 'portal.lost-found.claims', 'portal.lost-found.claims*'],
    ];
    $studentSection = collect($studentLinks)->contains(fn ($link) => request()->routeIs($link[1], ...((array) $link[2])));
@endphp

<ul class="portal-campus-links" aria-label="Informasi kampus">
    @foreach ($campusLinks as [$label, $route, $routes])
        <li>
            <a href="{{ route($route) }}" @if (request()->routeIs($route, $routes)) aria-current="{{ request()->routeIs($route) ? 'page' : 'location' }}" @endif>{{ $label }}</a>
        </li>
    @endforeach
    <li><a href="{{ request()->routeIs('portal.home') ? '#layanan' : route('portal.home').'#layanan' }}">Layanan</a></li>
    <li><a href="{{ request()->routeIs('portal.home') ? '#android' : route('portal.home').'#android' }}">Aplikasi Android</a></li>
</ul>

@if ($hasStudentNavigation)
    <details class="portal-nav-group portal-student-nav" data-portal-disclosure>
        <summary @class(['portal-nav-current' => $studentSection])>Layanan mahasiswa</summary>
        <ul class="portal-nav-panel">
            @foreach ($studentLinks as [$label, $route, $routes])
                <li>
                    <a href="{{ route($route) }}" @if (request()->routeIs($route, ...((array) $routes))) aria-current="{{ request()->routeIs($route) ? 'page' : 'location' }}" @endif>{{ $label }}</a>
                </li>
            @endforeach
        </ul>
    </details>
@endif

@if (! $isStudentSession && ($canAccessAdmin ?? ($portalUser?->is_active && $portalUser->role === 'admin')))
    <a class="portal-session-link" href="{{ route('admin.dashboard') }}">Panel Admin</a>
@elseif (! $portalUser)
    <a class="portal-session-link" href="{{ route('portal.login') }}" @if (request()->routeIs('portal.login')) aria-current="page" @endif>Masuk</a>
@elseif ($isStudentSession)
    <details class="portal-nav-group portal-account-nav" data-portal-disclosure>
        <summary @class(['portal-nav-current' => request()->routeIs('portal.account')])>Akun</summary>
        <ul class="portal-nav-panel">
            @if ($hasStudentNavigation)
                <li><a href="{{ route('portal.account') }}" @if (request()->routeIs('portal.account')) aria-current="page" @endif>Akun saya</a></li>
            @endif
            <li>
                <form method="post" action="{{ route('portal.logout') }}">
                    @csrf
                    <button class="portal-nav-button" type="submit">Keluar</button>
                </form>
            </li>
        </ul>
    </details>
@endif
