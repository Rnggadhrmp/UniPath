<ul>
    <li><a href="{{ route('portal.home') }}" aria-current="page">Beranda</a></li>
    <li><a href="{{ route('portal.home') }}#layanan">Layanan</a></li>
    <li><a href="{{ route('portal.home') }}#agenda">Agenda</a></li>
    <li><a href="{{ route('portal.home') }}#android">Aplikasi Android</a></li>
    @if ($canAccessAdmin)
        <li><a href="{{ route('admin.dashboard') }}">Panel Admin</a></li>
    @endif
</ul>
