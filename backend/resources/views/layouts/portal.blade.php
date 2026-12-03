<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Portal layanan kampus Fakultas Teknik Universitas Negeri Padang.">
    <title>@yield('title', 'UniPath · Portal FT UNP')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/portal.css', 'resources/js/portal.js'])
</head>
<body>
    @php($portalUser = auth('web')->user())
    @php($isStudentSession = session()->get(\App\Http\Controllers\StudentSessionController::SESSION_KEY) === true)
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>
    <header class="site-header">
        <div class="shell header-inner">
            <a class="brand" href="{{ route('portal.home') }}" aria-label="UniPath, beranda">
                <img src="{{ asset('favicon.svg') }}" width="40" height="40" alt="">
                <span>UniPath <small>FT UNP</small></span>
            </a>
            <nav class="desktop-nav" aria-label="Navigasi utama">
                @include('portal.navigation')
            </nav>
            <details class="mobile-nav">
                <summary>Menu</summary>
                <nav aria-label="Navigasi utama">
                    @include('portal.navigation')
                </nav>
            </details>
            @if ($hasActiveSession ?? $portalUser?->is_active)
                <span class="session-status">Sesi web aktif</span>
            @endif
        </div>
    </header>
    <main id="konten" tabindex="-1">
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="shell footer-inner">
            <div>
                <strong>UniPath</strong>
                <p>Fakultas Teknik Universitas Negeri Padang</p>
            </div>
            <a href="{{ route('portal.home') }}#layanan">Jelajahi layanan <span aria-hidden="true">↗</span></a>
        </div>
    </footer>
</body>
</html>
