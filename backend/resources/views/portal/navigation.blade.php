<ul>
    <li><a href="{{ route('portal.home') }}" @if (request()->routeIs('portal.home')) aria-current="page" @endif>Beranda</a></li>
    <li><a href="{{ route('portal.home') }}#layanan">Layanan</a></li>
    <li><a href="{{ route('portal.events.index') }}" @if (request()->routeIs('portal.events.*')) aria-current="{{ request()->routeIs('portal.events.index') ? 'page' : 'location' }}" @endif>Agenda</a></li>
    <li><a href="{{ route('portal.home') }}#android">Aplikasi Android</a></li>
    @if ($canAccessAdmin)
        <li><a href="{{ route('admin.dashboard') }}">Panel Admin</a></li>
    @endif
</ul>
