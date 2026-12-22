@php
    $shellAdmin = auth('admin')->user();
    $shellAdminName = $shellAdmin?->name ?: ($shellAdmin?->login_id ?: 'Admin Portal');
    $shellAdminMeta = $shellAdmin?->login_id && $shellAdmin->login_id !== $shellAdminName
        ? $shellAdmin->login_id
        : 'Administrator';
    $shellAdminInitials = collect(preg_split('/\s+/u', trim($shellAdminName), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'A';
    $shellSection = match (true) {
        request()->routeIs('admin.buildings.*', 'admin.rooms.*', 'admin.qr-checkpoints.*') => 'Data Kampus',
        request()->routeIs('admin.schedules.*', 'admin.reservations.*', 'admin.events.*') => 'Layanan',
        request()->routeIs('admin.reports.*', 'admin.lost-found.*') => 'Moderasi',
        default => 'Utama',
    };
@endphp
<div class="admin-workspace">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3 focus:text-indigo-800">Lewati ke konten utama</a>
    <header class="admin-mobile-bar">
        <button type="button" hidden data-admin-drawer-open aria-label="Buka menu Admin" aria-haspopup="dialog" aria-expanded="false" aria-controls="admin-drawer" class="admin-shell-control">
            @include('admin.partials.icon', ['name' => 'menu'])
        </button>
        <a href="{{ route('admin.dashboard') }}" class="admin-mobile-brand">@include('admin.partials.wordmark')</a>
        <div class="admin-header-context" aria-label="Lokasi halaman">
            <span class="admin-header-crumb-root">Admin</span>
            <span class="admin-header-crumb-sep" aria-hidden="true">@include('admin.partials.icon', ['name' => 'chevron-right'])</span>
            <span class="admin-header-crumb-section">{{ $shellSection }}</span>
            <span class="admin-header-crumb-sep" aria-hidden="true">@include('admin.partials.icon', ['name' => 'chevron-right'])</span>
            <strong class="admin-header-crumb-current">@yield('title', 'Ringkasan')</strong>
        </div>
        <div class="admin-header-actions">
            <button type="button" hidden class="admin-theme-pill admin-theme" data-admin-theme-toggle aria-label="Ubah tema tampilan">
                <span class="admin-theme-segment admin-theme-segment--sun" aria-hidden="true">
                    @include('admin.partials.icon', ['name' => 'sun'])
                </span>
                <span class="admin-theme-segment admin-theme-segment--moon" aria-hidden="true">
                    @include('admin.partials.icon', ['name' => 'moon'])
                </span>
                <span class="admin-theme-label sr-only"></span>
            </button>
            <div class="admin-header-user">
                <span class="admin-header-avatar" aria-hidden="true">{{ $shellAdminInitials }}</span>
                <div class="admin-header-user-meta">
                    <strong>{{ $shellAdminName }}</strong>
                    <small>{{ $shellAdminMeta }}</small>
                </div>
            </div>
        </div>
    </header>
    <aside class="admin-sidebar" data-admin-inline-navigation>
        @include('admin.partials.sidebar')
    </aside>
    <dialog class="admin-drawer" id="admin-drawer" aria-label="Menu UniPath">
        <div class="admin-drawer-control">
            <button type="button" data-admin-drawer-close autofocus class="admin-logout">
                @include('admin.partials.icon', ['name' => 'close'])
                Tutup menu
            </button>
        </div>
        @include('admin.partials.sidebar')
    </dialog>
    <main id="konten-utama" tabindex="-1" class="admin-main">
        @if (session('status'))
            <p role="status" class="admin-flash-success mb-5">{{ session('status') }}</p>
        @endif
        @if ($errors->any() && empty($localErrorSummary))
            <div role="alert" class="admin-message mb-5">
                <p class="font-semibold">Periksa kembali isian yang ditandai.</p>
                <ul class="mt-1 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
