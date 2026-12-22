@extends('layouts.portal')
@section('title', $room['name'].' · UniPath')
@section('content')
    <x-portal.campus-motion />
    @php
        $back = route('portal.locations.show', ['code' => $building['code']] + array_filter(request()->only('q', 'page', 'cari', 'kategori'), 'is_string')).'#ruang-'.$room['code'];
        $photo = $info ? \App\Services\ExhibitionDirectory::photo($room['code'], $room['name']) : null;
        $ar = $info['photo_route'] ?? false;
        $gallery = $ar ? ['ftk61.webp' => 'Pintu laboratorium', 'akses-5.webp' => 'Koridor menuju laboratorium', 'akses-2.webp' => 'Tangga akses'] : [];
    @endphp
    <article class="location-edition loc-v4 rd">
        <x-portal.back-link :href="$back">Kembali ke daftar ruangan</x-portal.back-link>
        <nav aria-label="Jejak halaman"><a href="{{ route('portal.locations.index') }}">Lokasi</a> / <a href="{{ $back }}">{{ $building['name'] }}</a> / {{ $room['code'] }}</nav>
        <div class="rd-layout">
            @if($photo)
                <figure>
                    <div @class(['rd-pics','rd-gallery' => $ar])>
                        @foreach($gallery ?: [$photo['detail'] => $room['name']] as $file => $caption)
                            <a href="{{ asset('images/rooms/'.$file) }}" aria-label="Perbesar foto {{ $caption }}" data-preview>
                                <img src="{{ asset('images/rooms/'.$file) }}" alt="{{ $caption }}" decoding="async">
                                <span aria-hidden="true">⛶</span>
                            </a>
                        @endforeach
                    </div>
                    <figcaption>{{ $photo['classification'] }} · Pilih foto untuk memperbesar</figcaption>
                </figure>
            @endif
            <section>
                <small>{{ $info['category'] ?? 'Ruangan' }} · {{ $room['code'] }}</small>
                <h1>{{ $room['name'] }}</h1>
                <div class="rd-meta">
                    <span>@include('portal.locations.symbol',['kind'=>'lokasi']) {{ $floor['label'] }}</span>
                    @if($info && $info['searchable'] && $info['capacity'])
                        <span>@include('portal.locations.symbol',['kind'=>'orang']) {{ $info['capacity'] }} orang</span>
                    @endif
                </div>
                @if($info)
                    <p>{{ $info['description'] }}</p>
                    <h2>Fasilitas</h2>
                    <ul class="rd-meta">
                        @foreach(explode(', ', $info['facilities']) as $facility)
                            <li>@include('portal.locations.symbol',['kind'=>strtolower($facility)]) {{ ucfirst($facility) }}</li>
                        @endforeach
                    </ul>
                    <div class="rd-actions">
                        <a href="{{ $back }}">Lihat lokasi</a>
                        <button type="button" data-guide>{{ $ar ? 'Simulasi AR di Android' : 'Panduan navigasi' }}</button>
                    </div>
                    @if($ar)
                        <details><summary>Tentang simulasi foto</summary>Delapan foto memperlihatkan jalur menuju laboratorium. Simulasi di aplikasi Android tidak menggunakan kamera atau melacak posisi.</details>
                    @endif
                    @if($info['searchable'])
                        <div class="rd-book">
                            <h2>Penggunaan ruang</h2>
                            <p>Periksa jadwal untuk waktu yang kamu pilih. Hasil mengikuti data yang tercatat.</p>
                            <div class="rd-actions">
                                <a class="rd-primary" href="{{ route('portal.classrooms.index') }}">Cek ketersediaan</a>
                                @if($info['reservable'] && auth('student')->check())
                                    <a href="{{ route('portal.reservations.create', $room['id']) }}">Reservasi ruangan</a>
                                @endif
                            </div>
                        </div>
                    @endif
                @endif
            </section>
        </div>
        @if($info)
            <aside>Informasi direktori · Penempatan ruang, kode, fasilitas dan kapasitas digunakan untuk demonstrasi. Konfirmasikan kondisi aktual kepada pihak fakultas.</aside>
        @endif
        @if($related->isNotEmpty())
            <h2>Ruangan terkait di {{ $floor['label'] }}</h2>
            <div class="rd-related">
                @foreach($related as $other)
                    @php
                        $otherPhoto = \App\Services\ExhibitionDirectory::photo($other['code'], $other['name']);
                    @endphp
                    <a href="{{ route('portal.locations.room', [$building['code'], $other['id']]) }}">
                        @if($otherPhoto)<img src="{{ asset('images/rooms/'.$otherPhoto['thumb']) }}" loading="lazy" alt="">@endif
                        <span>{{ $other['name'] }}<br><small>{{ $otherPhoto['classification'] ?? '' }}</small></span> →
                    </a>
                @endforeach
            </div>
        @endif
        <dialog aria-label="Pratinjau foto" class="rd-view"><img alt=""><button type="button" aria-label="Tutup foto">×</button></dialog>
        <dialog aria-labelledby="rd-guide">
            <h2 id="rd-guide">Panduan navigasi di Android</h2>
            <p>Buka UniPath Android, pilih Jelajahi Kampus, lalu cari <strong>{{ $room['name'] }}</strong>. Buka detail ruangan dan pilih {{ $ar ? 'Mulai Navigasi AR untuk mengikuti simulasi foto atau ' : '' }}Lihat lokasi untuk membuka denah dan memilih titik awal.</p>
            <div class="rd-actions"><button type="button">Tutup</button></div>
        </dialog>
    </article>
@endsection
