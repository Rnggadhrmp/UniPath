<nav aria-label="Navigasi admin" class="admin-nav">
    <div class="admin-nav-group admin-nav-group--primary" role="group" aria-label="Utama">
        <p class="admin-nav-label" aria-hidden="true">Utama</p>
        <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            @include('admin.partials.icon', ['name' => 'overview'])
            <span>Ringkasan</span>
        </a>
        <a href="{{ route('admin.recovery') }}" @if(request()->routeIs('admin.recovery*')) aria-current="page" @endif>
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 10h14v11H5ZM8 10V7a4 4 0 1 1 8 0v3M12 14v3"/></svg>
            <span>Pemulihan mahasiswa</span>
        </a>
    </div>

    <div class="admin-nav-group" role="group" aria-label="Data kampus">
        <p class="admin-nav-label" aria-hidden="true">Data Kampus</p>
        <ul>
            @foreach ([['admin.buildings.index', 'Gedung', 'building'], ['admin.rooms.index', 'Ruangan', 'room'], ['admin.qr-checkpoints.index', 'Checkpoint QR', 'qr']] as [$routeName, $label, $icon])
                @php($active = request()->routeIs($routeName) || request()->routeIs(str_replace('.index', '.*', $routeName)))
                <li>
                    <a href="{{ route($routeName) }}" @if ($active) aria-current="{{ request()->routeIs($routeName) ? 'page' : 'location' }}" @endif>
                        @include('admin.partials.icon', ['name' => $icon])
                        <span>{{ $label }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="admin-nav-group" role="group" aria-label="Layanan">
        <p class="admin-nav-label" aria-hidden="true">Layanan</p>
        <a href="{{ route('admin.schedules.index') }}" @if (request()->routeIs('admin.schedules.*')) aria-current="{{ request()->routeIs('admin.schedules.index') ? 'page' : 'location' }}" @endif>
            @include('admin.partials.icon', ['name' => 'calendar'])
            <span>Jadwal Ruangan</span>
        </a>
        <a href="{{ route('admin.reservations.index') }}" @if (request()->routeIs('admin.reservations.*')) aria-current="{{ request()->routeIs('admin.reservations.index') ? 'page' : 'location' }}" @endif>
            @include('admin.partials.icon', ['name' => 'calendar'])
            <span>Reservasi Ruangan</span>
        </a>
        <a href="{{ route('admin.events.index') }}" @if (request()->routeIs('admin.events.*')) aria-current="{{ request()->routeIs('admin.events.index') ? 'page' : 'location' }}" @endif>
            @include('admin.partials.icon', ['name' => 'calendar'])
            <span>Kegiatan Kampus</span>
        </a>
    </div>

    <div class="admin-nav-group" role="group" aria-label="Moderasi">
        <p class="admin-nav-label" aria-hidden="true">Moderasi</p>
        <a href="{{ route('admin.reports.index') }}" @if (request()->routeIs('admin.reports.*')) aria-current="{{ request()->routeIs('admin.reports.index') ? 'page' : 'location' }}" @endif>
            @include('admin.partials.icon', ['name' => 'report'])
            <span>Pelaporan Kampus</span>
        </a>
        <a href="{{ route('admin.lost-found.index') }}" @if (request()->routeIs('admin.lost-found.*')) aria-current="{{ request()->routeIs('admin.lost-found.index') ? 'page' : 'location' }}" @endif>
            @include('admin.partials.icon', ['name' => 'lost-found'])
            <span>Barang Hilang &amp; Temuan</span>
        </a>
    </div>
</nav>
