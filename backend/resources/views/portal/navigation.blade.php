<ul>
    <li><a href="{{ route('portal.home') }}" @if (request()->routeIs('portal.home')) aria-current="page" @endif>Beranda</a></li>
    <li><a href="{{ route('portal.home') }}#layanan">Layanan</a></li>
    <li><a href="{{ route('portal.locations.index') }}" @if (request()->routeIs('portal.locations.*')) aria-current="{{ request()->routeIs('portal.locations.index') ? 'page' : 'location' }}" @endif>Lokasi</a></li>
    <li><a href="{{ route('portal.events.index') }}" @if (request()->routeIs('portal.events.*')) aria-current="{{ request()->routeIs('portal.events.index') ? 'page' : 'location' }}" @endif>Agenda</a></li>
    <li><a href="{{ route('portal.lost-found.index') }}" @if (request()->routeIs('portal.lost-found.*')) aria-current="{{ request()->routeIs('portal.lost-found.index') ? 'page' : 'location' }}" @endif>Barang hilang</a></li>
    <li><a href="{{ route('portal.home') }}#android">Aplikasi Android</a></li>
    @if (! $isStudentSession && ($canAccessAdmin ?? ($portalUser?->is_active && $portalUser->role === 'admin')))
        <li><a href="{{ route('admin.dashboard') }}">Panel Admin</a></li>
    @elseif (! $portalUser)
        <li><a href="{{ route('portal.login') }}" @if (request()->routeIs('portal.login')) aria-current="page" @endif>Masuk</a></li>
    @elseif ($isStudentSession)
        @if ($portalUser->is_active && $portalUser->role === 'student')
            <li><a href="{{ route('portal.classrooms.index') }}" @if (request()->routeIs('portal.classrooms.index')) aria-current="page" @endif>Cari ruang</a></li>
            <li><a href="{{ route('portal.reports.index') }}" @if (request()->routeIs('portal.reports.*')) aria-current="{{ request()->routeIs('portal.reports.index') ? 'page' : 'location' }}" @endif>Riwayat laporan</a></li>
            <li><a href="{{ route('portal.reservations.index') }}" @if (request()->routeIs('portal.reservations.*')) aria-current="{{ request()->routeIs('portal.reservations.index') ? 'page' : 'location' }}" @endif>Riwayat reservasi</a></li>
            <li><a href="{{ route('portal.lost-found.mine') }}" @if (request()->routeIs('portal.lost-found.mine*')) aria-current="{{ request()->routeIs('portal.lost-found.mine') ? 'page' : 'location' }}" @endif>Laporan barang saya</a></li>
            <li><a href="{{ route('portal.account') }}" @if (request()->routeIs('portal.account')) aria-current="page" @endif>Akun saya</a></li>
            <li>
                <a href="{{ route('portal.notifications.index') }}" @if (request()->routeIs('portal.notifications.index')) aria-current="page" @endif
                    @isset($notificationUnreadCount) aria-label="Notifikasi, {{ $notificationUnreadCount }} belum dibaca" @endisset>
                    Notifikasi
                    @isset($notificationUnreadCount)
                        <span class="event-status" aria-hidden="true">{{ $notificationUnreadCount }}</span>
                    @endisset
                </a>
            </li>
        @endif
        <li>
            <form method="post" action="{{ route('portal.logout') }}">
                @csrf
                <button class="portal-nav-button" type="submit">Keluar</button>
            </form>
        </li>
    @endif
</ul>
