@extends('layouts.portal')

@section('title')
    {{ $item->title }} · Barang hilang dan temuan · UniPath
@endsection

@section('content')
    <article class="shell events-page">
        <a class="event-action" href="{{ route('portal.lost-found.index') }}"><span aria-hidden="true">←</span> Kembali ke daftar barang</a>
        <header class="events-heading">
            <p class="eyebrow">@include('portal.lost-found.labels')</p>
            <h1>{{ $item->title }}</h1>
            <span class="event-status">Dipublikasikan</span>
        </header>

        <div class="location-layout">
            <section aria-labelledby="rincian-barang">
                <h2 id="rincian-barang">Rincian laporan</h2>
                <dl class="event-facts">
                    <dt>Tanggal kejadian</dt>
                    <dd>
                        @if ($item->incident_date)
                            @include('portal.lost-found.date')
                        @else
                            Belum dicantumkan
                        @endif
                    </dd>
                    <dt>Lokasi kejadian</dt>
                    <dd>{{ filled($item->location_description) ? $item->location_description : 'Belum dicantumkan' }}</dd>
                    <dt>Deskripsi</dt>
                    <dd class="event-description">{{ filled($item->description) ? $item->description : 'Belum dicantumkan' }}</dd>
                </dl>
            </section>
            @include('portal.lost-found.android')
        </div>
    </article>
@endsection
