@extends('layouts.portal')

@section('title', 'Detail laporan saya · UniPath')

@section('content')
    <article class="shell events-page report-page">
        <a class="event-action" href="{{ route('portal.lost-found.mine') }}">
            <span aria-hidden="true">←</span> Kembali ke laporan saya
        </a>
        <header class="events-heading">
            <p class="eyebrow">
                @include('portal.lost-found.labels')
                <span aria-hidden="true">·</span>
                {{ \App\Models\LostFoundItem::STATUSES[$item->status] ?? 'Status tidak tersedia' }}
            </p>
            <h1>{{ $item->title }}</h1>
            <span class="event-status">{{ \App\Models\LostFoundItem::STATUSES[$item->status] ?? 'Status tidak tersedia' }}</span>
        </header>
        @if (session('submittedLostFoundItem') === $item->public_id)
            <p class="agenda-message" role="status">
                {{ $item->item_type === 'found' ? 'Laporan barang temuan telah diterima.' : 'Laporan barang hilang telah diterima.' }}
                Status laporan dapat dilihat di halaman ini.
            </p>
        @endif
        <dl class="event-facts">
            <dt>Tanggal kejadian</dt>
            <dd>
                @if ($item->incident_date)
                    @include('portal.lost-found.date')
                @else
                    Belum dicantumkan
                @endif
            </dd>
            <dt>Lokasi yang Anda laporkan</dt>
            <dd>{{ filled($item->location_description) ? $item->location_description : 'Belum dicantumkan' }}</dd>
            <dt>Deskripsi</dt>
            <dd class="event-description">{{ filled($item->description) ? $item->description : 'Belum dicantumkan' }}</dd>
            <dt>Dilaporkan</dt>
            <dd>@include('portal.reports.date', ['date' => $item->created_at])</dd>
            @if ($item->updated_at && $item->created_at && $item->updated_at->gt($item->created_at))
                <dt>Terakhir diperbarui</dt>
                <dd>@include('portal.reports.date', ['date' => $item->updated_at])</dd>
            @endif
            <dt>Referensi laporan</dt>
            <dd>{{ $item->public_id }}</dd>
        </dl>
    </article>
@endsection
