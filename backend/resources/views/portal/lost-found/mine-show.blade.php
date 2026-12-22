@extends('layouts.portal')

@section('title', 'Detail laporan saya · UniPath')

@section('content')
    <article class="shell events-page student-service report-page lf-edition">
        <x-portal.back-link :href="route('portal.lost-found.mine')">Kembali ke laporan saya</x-portal.back-link>
        <header class="events-heading lf-heading lf-personal">
            @unless ($photos = $item->visibleGallery())
                @include('portal.lost-found.illustration', ['category' => $item->category])
            @endunless
            @include('portal.lost-found.public-labels')
            <h1>{{ $item->title }}</h1>
            <span class="event-status" data-lf-status="{{ $item->status }}">{{ \App\Models\LostFoundItem::STATUSES[$item->status] ?? 'Status tidak tersedia' }}</span>
        </header>
        @if (session('submittedLostFoundItem') === $item->public_id)
            <p class="up-feedback" data-tone="success" role="status">
                {{ $item->item_type === 'found' ? 'Laporan barang temuan telah diterima.' : 'Laporan barang hilang telah diterima.' }}
                Status laporan dapat dilihat di halaman ini.
            </p>
        @endif
        @if ($photos)
            <div class="lf-owner-media">@include('portal.lost-found.gallery', ['photos' => $photos])</div>
        @endif
        @if ($message = $item->ownerPhotoStatus())
            <p class="up-feedback" data-tone="info"><strong>Foto barang</strong> {{ $message }}</p>
        @endif
        <div class="event-detail-grid lf-card">
            <dl class="event-facts">
                @foreach (\App\Services\LostFoundMedia::LABELS as $key => $label)
                    @if (filled($item->item_media['fields'][$key] ?? null))
                        <dt>{{ $label }}</dt>
                        <dd>{{ $item->item_media['fields'][$key] }}</dd>
                    @endif
                @endforeach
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
                <dt>Dilaporkan</dt>
                <dd>@include('portal.reports.date', ['date' => $item->created_at])</dd>
                @if ($item->updated_at && $item->created_at && $item->updated_at->gt($item->created_at))
                    <dt>Terakhir diperbarui</dt>
                    <dd>@include('portal.reports.date', ['date' => $item->updated_at])</dd>
                @endif
                <dt>Referensi laporan</dt>
                <dd>{{ $item->public_id }}</dd>
            </dl>
            <section class="campus-reading" aria-labelledby="deskripsi-barang-saya">
                <h2 id="deskripsi-barang-saya">Deskripsi</h2>
                <p class="event-description">{{ filled($item->description) ? $item->description : 'Belum dicantumkan' }}</p>
            </section>
        </div>
    </article>
@endsection
