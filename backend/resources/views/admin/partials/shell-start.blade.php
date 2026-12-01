<div class="admin-workspace">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3 focus:text-indigo-800">Lewati ke konten utama</a>
    <header class="admin-mobile-bar">
        <a href="{{ route('admin.dashboard') }}" class="admin-wordmark">UniPath <span>Admin</span></a>
        <button type="button" hidden data-admin-drawer-open aria-haspopup="dialog" aria-expanded="false" aria-controls="admin-drawer" class="admin-action">
            @include('admin.partials.icon', ['name' => 'menu'])
            Menu
        </button>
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
            <p role="status" class="mb-4 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="admin-message mb-4">
                <p class="font-semibold">Periksa kembali isian yang ditandai.</p>
                <ul class="mt-1 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
