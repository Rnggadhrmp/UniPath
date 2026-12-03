@extends('layouts.portal')

@section('title', 'Riwayat reservasi · UniPath')

@section('content')
    <div class="shell events-page reservation-page">
        <header class="events-heading">
            <h1>Riwayat reservasi</h1>
            <p class="intro">Lihat jadwal dan status reservasi ruangan Anda. Waktu ditampilkan dalam WIB.</p>
        </header>

        @if ($reservations->isEmpty())
            <p class="agenda-message">{{ $reservations->onFirstPage() ? 'Anda belum pernah mengajukan reservasi ruangan.' : 'Tidak ada reservasi di halaman ini.' }}</p>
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
                            @if ($reservation->room?->floor?->building)
                                <p>{{ $reservation->room->name }} · {{ $reservation->room->floor->building->name }}</p>
                            @else
                                <p>Informasi lokasi tidak tersedia.</p>
                            @endif
                            <p>@include('portal.reservations.interval')</p>
                        </div>
                        @include('portal.reservations.status')
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($reservations->hasPages())
            <nav class="event-pagination" aria-label="Halaman riwayat reservasi">
                @if ($reservations->previousPageUrl())
                    <a class="event-action" href="{{ $reservations->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                @endif
                <span>Halaman {{ $reservations->currentPage() }}</span>
                @if ($reservations->nextPageUrl())
                    <a class="event-action" href="{{ $reservations->nextPageUrl() }}" rel="next">Berikutnya</a>
                @endif
            </nav>
        @endif
    </div>
@endsection
