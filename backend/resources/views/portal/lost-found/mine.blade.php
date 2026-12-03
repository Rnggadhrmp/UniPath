@extends('layouts.portal')

@section('title', 'Laporan Lost & Found saya · UniPath')

@section('content')
    <div class="shell events-page report-page">
        <header class="events-heading">
            <p class="eyebrow">Lost &amp; Found pribadi</p>
            <h1>Laporan Lost &amp; Found saya</h1>
            <p class="intro">Riwayat barang hilang dan temuan yang Anda laporkan. Laporan di halaman ini bersifat pribadi.</p>
            <nav class="event-filters" aria-label="Layanan Lost &amp; Found pribadi">
                <a href="{{ route('portal.lost-found.mine') }}" aria-current="page">Laporan Saya</a>
                <a href="{{ route('portal.lost-found.claims') }}">Klaim Saya</a>
            </nav>
            <div class="report-submission-links">
                <a class="button" href="{{ route('portal.lost-found.lost.create') }}">Laporkan Barang Hilang</a>
                <a class="button" href="{{ route('portal.lost-found.found.create') }}">Laporkan Barang Ditemukan</a>
            </div>
            <a class="event-action" href="{{ route('portal.lost-found.index') }}">Lihat daftar Lost &amp; Found publik</a>
        </header>

        @if ($items->isEmpty())
            <p class="agenda-message">{{ $items->onFirstPage() ? 'Anda belum pernah melaporkan barang hilang atau temuan.' : 'Tidak ada laporan di halaman ini.' }}</p>
        @else
            <ul class="event-list event-results report-list">
                @foreach ($items as $item)
                    <li class="event-row">
                        <div>
                            <p class="event-category">
                                @include('portal.lost-found.labels')
                                <span aria-hidden="true">·</span>
                                {{ \App\Models\LostFoundItem::STATUSES[$item->status] ?? 'Status tidak tersedia' }}
                            </p>
                            <h2><a href="{{ route('portal.lost-found.mine.show', $item->public_id) }}">{{ $item->title }}</a></h2>
                            @if ($item->incident_date)
                                <p>@include('portal.lost-found.date')</p>
                            @endif
                        </div>
                        <span class="event-status">{{ \App\Models\LostFoundItem::STATUSES[$item->status] ?? 'Status tidak tersedia' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($items->hasPages())
            <nav class="event-pagination" aria-label="Halaman laporan Lost &amp; Found saya">
                @if ($items->previousPageUrl())
                    <a class="event-action" href="{{ $items->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                @endif
                <span>Halaman {{ $items->currentPage() }}</span>
                @if ($items->nextPageUrl())
                    <a class="event-action" href="{{ $items->nextPageUrl() }}" rel="next">Berikutnya</a>
                @endif
            </nav>
        @endif
    </div>
@endsection
