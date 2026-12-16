<div class="lf-history-actions">
    @if ($isClaim)
        <a href="{{ route('portal.lost-found.index') }}">Lihat daftar barang</a>
    @else
        <a href="{{ route('portal.lost-found.lost.create') }}">
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="10" cy="10" r="7"/><path d="m15 15 6 6M7 10h6"/>
            </svg>
            Laporkan Barang Hilang
        </a>
        <a href="{{ route('portal.lost-found.found.create') }}">
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="10" cy="10" r="7"/><path d="m15 15 6 6M7 10l2 2 4-4"/>
            </svg>
            Laporkan Barang Ditemukan
        </a>
    @endif
</div>
