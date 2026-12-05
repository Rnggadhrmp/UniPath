@extends('layouts.portal')

@section('title', 'Riwayat reservasi · UniPath')

@section('content')
    <div class="shell student-service reservation-edition">
        <header class="reservation-heading reservation-heading-action">
            <div>
                <p class="eyebrow">Ruang saya</p>
                <h1>Riwayat reservasi</h1>
                <p>Lihat jadwal dan status pengajuan pribadi. Waktu ditampilkan dalam WIB.</p>
            </div>
            <a class="event-action reservation-primary" href="{{ route('portal.classrooms.index') }}">Cari ruang untuk reservasi <span aria-hidden="true">↗</span></a>
        </header>

        <section class="reservation-card" aria-labelledby="daftar-reservasi">
            <h2 id="daftar-reservasi">Daftar pengajuan</h2>
            @if ($reservations->isEmpty())
                <p class="agenda-message student-message">{{ $reservations->onFirstPage() ? 'Anda belum pernah mengajukan reservasi ruangan.' : 'Tidak ada reservasi di halaman ini.' }}</p>
            @else
                <ul class="reservation-history">
                    @foreach ($reservations as $reservation)
                        <li>
                            <p class="student-reservation-time">@include('portal.reservations.interval')</p>
                            <div class="reservation-location">
                                @if ($reservation->room?->floor?->building)
                                    <h3>{{ $reservation->room->name }}</h3>
                                    <p>{{ $reservation->room->floor->building->name }}</p>
                                @else
                                    <p>Informasi lokasi tidak tersedia.</p>
                                @endif
                            </div>
                            @include('portal.reservations.status')
                            <a class="event-action" href="{{ route('portal.reservations.show', $reservation->id) }}">Reservasi #{{ $reservation->id }} <span aria-hidden="true">↗</span></a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @include('portal.public-pagination', ['paginator' => $reservations, 'label' => 'Halaman riwayat reservasi'])
        </section>
        <aside class="reservation-card reservation-notice">
            <h2>Pengajuan dan persetujuan</h2>
            <p>Riwayat ini hanya menampilkan pengajuan Anda. Pengajuan yang berstatus Diajukan atau Ditinjau masih menunggu keputusan Admin.</p>
        </aside>
    </div>
@endsection
