@extends('layouts.portal')

@section('title', 'Detail reservasi · UniPath')

@section('content')
    <article class="room-v4 rv-show">
        <x-portal.back-link :href="route('portal.reservations.index')">Kembali ke riwayat reservasi</x-portal.back-link>
        <header class="rv-hero">
            <div>
                <p class="eyebrow">Detail pengajuan</p>
                <h1>Reservasi #{{ $reservation->id }}</h1>
                @include('portal.reservations.status')
            </div>
            <div class="rv-art" aria-hidden="true"></div>
        </header>

        @if (session('reservationFeedback.id') === $reservation->id)
            <p class="agenda-message student-message student-success" role="status">{{ session('reservationFeedback.message') }}</p>
        @endif

        @php($purposes = \App\Services\ReservationWorkflow::PURPOSES + ['replacement_class' => 'Kelas pengganti'])
        <div class="rv-panel rv-detail">
            <section class="reservation-card student-reservation-schedule" aria-labelledby="jadwal-reservasi">
                <h2 id="jadwal-reservasi">Jadwal reservasi</h2>
                <p>@include('portal.reservations.interval')</p>
            </section>
            <dl>
                <dt>Lokasi</dt>
                <dd>
                    @if ($reservation->room?->floor?->building)
                        {{ $reservation->room->name }} · {{ $reservation->room->floor->building->name }}
                    @else
                        Informasi lokasi tidak tersedia.
                    @endif
                </dd>
                @if (isset($purposes[$reservation->purpose]))
                    <dt>Tujuan pengajuan</dt>
                    <dd>{{ $purposes[$reservation->purpose] }}</dd>
                @endif
                @if ($reservation->created_at)
                    <dt>Diajukan</dt>
                    <dd>@include('portal.reports.date', ['date' => $reservation->created_at])</dd>
                @endif
                @if ($reservation->created_at && $reservation->updated_at && $reservation->updated_at->gt($reservation->created_at))
                    <dt>Terakhir diperbarui</dt>
                    <dd>@include('portal.reports.date', ['date' => $reservation->updated_at])</dd>
                @endif
            </dl>
        </div>
        @if (in_array('cancelled', \App\Services\ReservationWorkflow::next($reservation->status), true))
            <a class="rv-button rv-danger" href="{{ route('portal.reservations.cancel.confirm', $reservation->id) }}">Batalkan pengajuan</a>
        @endif
    </article>
@endsection
