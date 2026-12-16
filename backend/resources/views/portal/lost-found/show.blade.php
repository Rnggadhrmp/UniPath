@extends('layouts.portal')

@section('title')
    {{ $item->title }} · Barang hilang dan temuan · UniPath
@endsection

@section('content')
    <article class="shell events-page campus-public lf-edition">
        <x-portal.back-link :href="route('portal.lost-found.index')">Kembali ke daftar barang</x-portal.back-link>
        <div class="lf-split">
            <div class="lf-folio">
                @include('portal.lost-found.illustration', ['category' => $item->category])
                <small>Ilustrasi kategori · {{ \App\Models\LostFoundItem::CATEGORIES[$item->category] ?? 'Lainnya' }}</small>
            </div>
            <div>
                <header class="events-heading lf-heading">
                    @include('portal.lost-found.public-labels')
                    <h1>{{ $item->title }}</h1>
                    <span class="event-status">Dipublikasikan</span>
                </header>

                <div class="location-layout lf-detail-layout">
                    <section class="campus-facts campus-item-detail lf-card" aria-labelledby="rincian-barang">
                        <h2 id="rincian-barang">Rincian laporan</h2>
                        <dl>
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
                        </dl>
                        <div class="campus-reading">
                            <h3>Deskripsi</h3>
                            <p class="event-description">{{ filled($item->description) ? $item->description : 'Belum dicantumkan' }}</p>
                        </div>
                    </section>
                    @include('portal.lost-found.android')
                </div>
            </div>
        </div>
    </article>
@endsection
