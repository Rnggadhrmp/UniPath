@extends('layouts.portal')

@section('title', 'Riwayat reservasi · UniPath')

@section('content')
    <div class="room-v4 rv-index">
        <header class="rv-hero">
            <div>
                <p class="eyebrow">Ruang saya</p>
                <h1>Riwayat reservasi</h1>
                <p>Lihat jadwal dan status pengajuan pribadi. Waktu ditampilkan dalam WIB.</p>
            </div>
            <div class="rv-art" aria-hidden="true"></div>
        </header>

        <section aria-labelledby="daftar-reservasi">
            <div class="rv-bar">
                <h2 id="daftar-reservasi">Daftar pengajuan</h2>
                @unless ($reservations->isEmpty())
                    <a class="rv-button" href="{{ route('portal.classrooms.index') }}">Cari ruang untuk reservasi</a>
                @endunless
            </div>
            @if ($reservations->isEmpty())
                <div class="rv-panel rv-empty">
                    <div class="rv-art" aria-hidden="true"></div>
                    <div>
                        <h3>{{ $reservations->onFirstPage() ? 'Belum ada reservasi' : 'Tidak ada reservasi di halaman ini.' }}</h3>
                        @if ($reservations->onFirstPage())
                            <p>Anda belum pernah mengajukan reservasi ruangan.</p>
                        @endif
                        <a class="rv-button" href="{{ route('portal.classrooms.index') }}">Cari ruang untuk reservasi</a>
                    </div>
                </div>
            @else
                <div class="rv-panel">
                    <div class="rv-row rv-labels" aria-hidden="true"><span>Ruang</span><span>Jadwal</span><span>Status</span></div>
                    <ul class="reservation-history">
                        @foreach ($reservations as $reservation)
                            <li class="rv-row">
                                <div class="reservation-location">
                                    @if ($reservation->room?->floor?->building)
                                        <h3>{{ \App\Services\ExhibitionDirectory::historicalName($reservation) }}</h3>
                                        <p>{{ $reservation->room->floor->building->name }}</p>
                                    @else
                                        <p>Informasi lokasi tidak tersedia.</p>
                                    @endif
                                </div>
                                <p class="student-reservation-time">@include('portal.reservations.interval')</p>
                                @include('portal.reservations.status')
                                <a class="rv-link" href="{{ route('portal.reservations.show', $reservation->id) }}">Reservasi #{{ $reservation->id }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @include('portal.public-pagination', ['paginator' => $reservations, 'label' => 'Halaman riwayat reservasi'])
        </section>
        <aside class="reservation-card reservation-notice">
            <h2 class="sr-only">Pengajuan dan persetujuan</h2>
            <p>Riwayat ini hanya menampilkan pengajuan Anda. Pengajuan yang berstatus Diajukan atau Ditinjau masih menunggu keputusan Admin.</p>
        </aside>
    </div>
@endsection
