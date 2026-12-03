@extends('layouts.portal')

@section('title', 'Klaim Lost & Found saya · UniPath')

@section('content')
    <div class="shell events-page report-page">
        <header class="events-heading">
            <p class="eyebrow">Lost &amp; Found pribadi</p>
            <h1>Klaim Lost &amp; Found saya</h1>
            <p class="intro">Riwayat klaim yang Anda ajukan. Informasi barang ditampilkan jika masih tersedia untuk publik.</p>
            <nav class="event-filters" aria-label="Layanan Lost &amp; Found pribadi">
                <a href="{{ route('portal.lost-found.mine') }}">Laporan Saya</a>
                <a href="{{ route('portal.lost-found.claims') }}" aria-current="page">Klaim Saya</a>
            </nav>
            <a class="event-action" href="{{ route('portal.lost-found.index') }}">Lihat daftar Lost &amp; Found publik</a>
        </header>

        @if ($claims->isEmpty())
            <p class="agenda-message">{{ $claims->onFirstPage() ? 'Anda belum pernah mengajukan klaim.' : 'Tidak ada klaim di halaman ini.' }}</p>
        @else
            <ul class="event-list event-results report-list">
                @foreach ($claims as $claim)
                    <li class="event-row">
                        <div>
                            <h2><a href="{{ route('portal.lost-found.claims.show', $claim->public_id) }}">
                                {{ $claim->item?->title ?? 'Klaim barang · '.$claim->public_id }}
                            </a></h2>
                            <p>Diajukan @include('portal.reports.date', ['date' => $claim->created_at])</p>
                        </div>
                        <span class="event-status">{{ \App\Models\LostFoundClaim::STATUSES[$claim->status] ?? 'Status tidak tersedia' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($claims->hasPages())
            <nav class="event-pagination" aria-label="Halaman klaim saya">
                @if ($claims->previousPageUrl())
                    <a class="event-action" href="{{ $claims->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                @endif
                <span>Halaman {{ $claims->currentPage() }}</span>
                @if ($claims->nextPageUrl())
                    <a class="event-action" href="{{ $claims->nextPageUrl() }}" rel="next">Berikutnya</a>
                @endif
            </nav>
        @endif
    </div>
@endsection
