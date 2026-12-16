@php
    $campusLinks = [
        ['Beranda', $homeRoute, $homeRoute],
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
    @if ($hasStudentNavigation)
        <li>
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
        </li>
    @endif
</ul>

@if (! $hasStudentNavigation)
    <a class="portal-session-link" href="{{ route('portal.login') }}" @if (request()->routeIs('portal.login')) aria-current="page" @endif>Masuk</a>
@endif
