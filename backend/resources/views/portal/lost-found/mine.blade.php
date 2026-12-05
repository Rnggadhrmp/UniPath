@extends('layouts.portal')

@section('title', 'Laporan Lost & Found saya · UniPath')

@section('content')
    <div class="shell events-page student-service report-page lf-edition">
        <header class="events-heading lf-heading">
            <p class="eyebrow">Lost &amp; Found pribadi</p>
            <h1>Laporan Lost &amp; Found saya</h1>
            <p class="intro">Riwayat barang hilang dan temuan yang Anda laporkan. Laporan di halaman ini bersifat pribadi.</p>
            <nav class="event-filters lf-tabs" aria-label="Layanan Lost &amp; Found pribadi">
                <a href="{{ route('portal.lost-found.mine') }}" aria-current="page">Laporan Saya</a>
                <a href="{{ route('portal.lost-found.claims') }}">Klaim Saya</a>
            </nav>
            <div class="report-submission-links">
                <a class="button" href="{{ route('portal.lost-found.lost.create') }}">Laporkan Barang Hilang</a>
                <a class="event-action" href="{{ route('portal.lost-found.found.create') }}">Laporkan Barang Ditemukan</a>
            </div>
            <a class="event-action" href="{{ route('portal.lost-found.index') }}">Lihat daftar Lost &amp; Found publik</a>
        </header>

        <section class="lf-card" aria-labelledby="lf-history-title">
            <h2 id="lf-history-title">Daftar laporan</h2>
            @if ($items->isEmpty())
                <p class="agenda-message student-message">{{ $items->onFirstPage() ? 'Anda belum pernah melaporkan barang hilang atau temuan.' : 'Tidak ada laporan di halaman ini.' }}</p>
            @else
                <ul class="event-list event-results report-list">
                    @foreach ($items as $item)
                        <li class="event-row">
                            <div>
                                @include('portal.lost-found.public-labels')
                                <h3><a href="{{ route('portal.lost-found.mine.show', $item->public_id) }}">{{ $item->title }}</a></h3>
                                @if ($item->incident_date)
                                    <p>@include('portal.lost-found.date')</p>
                                @endif
                            </div>
                            <span class="event-status" data-lf-status="{{ $item->status }}">{{ \App\Models\LostFoundItem::STATUSES[$item->status] ?? 'Status tidak tersedia' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @include('portal.public-pagination', ['paginator' => $items, 'label' => 'Halaman laporan barang saya'])
        </section>
    </div>
@endsection
