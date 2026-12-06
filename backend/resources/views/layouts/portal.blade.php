<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Portal layanan kampus Fakultas Teknik Universitas Negeri Padang.">
    <title>@yield('title', 'UniPath · Portal FT UNP')</title>
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('branding/unipath-icon-16.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('branding/unipath-icon-32.png') }}">
    <script>
        try {
            const theme = localStorage.getItem('unipath.portal.theme');
            if (theme === 'light' || theme === 'dark') document.documentElement.dataset.theme = theme;
        } catch {
            // CSS mengikuti preferensi sistem jika penyimpanan tidak tersedia.
        }
    </script>
    @vite(['resources/css/portal.css', 'resources/js/portal.js'])
</head>
<body>
    @php($portalUser = auth('student')->user())
    @php($isStudentSession = session()->get(\App\Http\Controllers\StudentSessionController::SESSION_KEY) === true)
    @php($hasStudentNavigation = $isStudentSession && $portalUser?->role === 'student' && $portalUser->is_active && ! $portalUser->trashed())
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>
    <header class="site-header" data-portal-header>
        <div class="shell header-inner">
            <a class="brand" href="{{ route('portal.home') }}" aria-label="UniPath, beranda">
                <img src="{{ asset('branding/unipath-symbol-dark.png') }}" width="40" height="40" alt="">
                <span>UniPath <small>FT UNP</small></span>
            </a>
            <nav id="portal-navigation" class="portal-navigation" aria-label="Navigasi utama">
                @include('portal.navigation')
            </nav>
            @if ($hasStudentNavigation)
                <a class="portal-notifications" href="{{ route('portal.notifications.index') }}" @if (request()->routeIs('portal.notifications.index')) aria-current="page" @endif
                    @isset($notificationUnreadCount) aria-label="Notifikasi, {{ $notificationUnreadCount }} belum dibaca" @endisset>
                    Notifikasi
                    @isset($notificationUnreadCount)
                        <span class="event-status" aria-hidden="true">{{ $notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount }}</span>
                    @endisset
                </a>
            @endif
            <button class="portal-theme-toggle" type="button" aria-label="Mode gelap" aria-pressed="false" title="Mode gelap" hidden>
                <span class="theme-sun" aria-hidden="true"></span>
                <span class="theme-moon" aria-hidden="true"></span>
            </button>
            <button class="portal-menu-toggle" type="button" aria-controls="portal-navigation" aria-expanded="false" data-portal-menu-toggle hidden>Menu</button>
        </div>
    </header>
    <main id="konten" tabindex="-1">
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="shell footer-inner">
            <div class="footer-grid">
                <div class="footer-column">
                    <div class="footer-brand">
                        <img class="footer-brand-mark" src="{{ asset('branding/unipath-symbol-dark.png') }}" width="32" height="32" alt="">
                        <div>
                            <strong>UniPath</strong>
                            <p>Fakultas Teknik Universitas Negeri Padang</p>
                        </div>
                    </div>
                    <p class="footer-description">Portal layanan kampus untuk pengunjung dan mahasiswa FT UNP.</p>
                </div>
                <nav class="footer-column" aria-label="Layanan di footer">
                    <h2>Layanan</h2>
                    <ul>
                        <li><a href="{{ route('portal.locations.index') }}">Lokasi Kampus</a></li>
                        <li><a href="{{ route('portal.events.index') }}">Agenda</a></li>
                        @if (! $portalUser || $hasStudentNavigation)
                            <li><a href="{{ route('portal.classrooms.index') }}">Cari Ruang</a></li>
                        @endif
                        <li><a href="{{ route('portal.lost-found.index') }}">Barang Hilang</a></li>
                    </ul>
                </nav>
                <nav class="footer-column" aria-label="Informasi di footer">
                    <h2>Informasi</h2>
                    <ul>
                        <li><a href="{{ route('portal.home') }}">Beranda UniPath</a></li>
                        <li><a href="{{ route('portal.home') }}#android">Aplikasi Android</a></li>
                    </ul>
                </nav>
                <div class="footer-column">
                    <h2>Kampus</h2>
                    <p>Fakultas Teknik<br>Universitas Negeri Padang</p>
                </div>
            </div>
            <hr class="footer-divider" aria-hidden="true">
            <p class="footer-copyright">© {{ now()->year }} Fakultas Teknik Universitas Negeri Padang</p>
            <a href="{{ route('portal.home') }}#layanan">Jelajahi layanan <span aria-hidden="true">↗</span></a>
        </div>
    </footer>
</body>
</html>
