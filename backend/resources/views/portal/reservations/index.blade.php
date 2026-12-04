@extends('layouts.portal')

@section('title', 'Riwayat reservasi · UniPath')

@section('content')
    <div class="shell events-page student-service reservation-page">
        <header class="events-heading">
            <h1>Riwayat reservasi</h1>
            <p class="intro">Lihat jadwal dan status reservasi ruangan Anda. Waktu ditampilkan dalam WIB.</p>
        </header>

        @if ($reservations->isEmpty())
            <p class="agenda-message student-message">{{ $reservations->onFirstPage() ? 'Anda belum pernah mengajukan reservasi ruangan.' : 'Tidak ada reservasi di halaman ini.' }}</p>
        @else
            <ul class="event-list event-results reservation-list">
                @foreach ($reservations as $reservation)
                    <li class="event-row">
                        <div>
                            <h2>
                                <a href="{{ route('portal.reservations.show', $reservation->id) }}">
                                    Reservasi #{{ $reservation->id }}
                                </a>
                            </h2>
                            <p class="student-reservation-time">@include('portal.reservations.interval')</p>
                            @if ($reservation->room?->floor?->building)
                                <p>{{ $reservation->room->name }} · {{ $reservation->room->floor->building->name }}</p>
                            @else
                                <p>Informasi lokasi tidak tersedia.</p>
                            @endif
                        </div>
                        @include('portal.reservations.status')
                    </li>
                @endforeach
            </ul>
        @endif

        @include('portal.public-pagination', ['paginator' => $reservations, 'label' => 'Halaman riwayat reservasi'])
    </div>
@endsection
