@extends('layouts.portal')

@section('title')
    {{ $item->title }} · Barang hilang dan temuan · UniPath
@endsection

@section('content')
    <article class="shell events-page campus-public lf-edition">
        <x-portal.back-link :href="route('portal.lost-found.index')">Kembali ke daftar barang</x-portal.back-link>
        <div class="lf-split">
            @include('portal.lost-found.gallery', ['photos' => $item->gallery()])
            <div class="lf-record">
                <header>
                    <span class="campus-item-type @if ($item->item_type === 'found') campus-item-found @endif">
                        {{ \App\Models\LostFoundItem::TYPES[$item->item_type] ?? 'Laporan barang' }}
                    </span>
                    <h1>{{ $item->title }}</h1>
                </header>
                @php
                    $facts = [
                        'Informasi barang' => [
                            ['Kategori', \App\Models\LostFoundItem::CATEGORIES[$item->category] ?? 'Lainnya', 'M3 3h7l11 11-7 7L3 10z M7 7h.1'],
                            ['Merek', $item->item_media['fields']['brand'] ?? null, 'M5 21V3h14v18l-7-5z'],
                            ['Warna', $item->item_media['fields']['color'] ?? null, 'M12 2C8 8 5 11 5 15a7 7 0 0 0 14 0c0-4-3-7-7-13z M9 15q0 3 3 3'],
                            ['Ciri-ciri khusus', $item->item_media['fields']['features'] ?? null, 'M4 6h16M4 12h10M4 18h13'],
                        ],
                        'Rincian kejadian' => [
                            ['Tanggal kejadian', $item->incident_date?->locale('id')->translatedFormat('j F Y') ?? 'Belum dicantumkan', 'M3 5h18v16H3zM7 3v5m10-5v5M3 10h18'],
                            ['Lokasi kejadian', $item->location_description ?: 'Belum dicantumkan', 'M12 22S4 15 4 10a8 8 0 1 1 16 0c0 5-8 12-8 12z M15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0'],
                            ['Status laporan', 'Dipublikasikan', 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M8 12l3 3 5-6'],
                        ],
                    ];
                @endphp
                @foreach ($facts as $heading => $rows)
                    <section class="lf-spec">
                        <h2>{{ $heading }}</h2>
                        <dl>
                            @foreach ($rows as [$label, $value, $icon])
                                @continue(blank($value))
                                <div>
                                    <dt>
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}"/></svg>
                                        {{ $label }}
                                    </dt>
                                    <dd>{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endforeach
                <section class="lf-copy">
                    <h2>Deskripsi</h2>
                    <p>{{ filled($item->description) ? $item->description : 'Belum dicantumkan' }}</p>
                </section>
                @include('portal.lost-found.android')
            </div>
        </div>
    </article>
@endsection
