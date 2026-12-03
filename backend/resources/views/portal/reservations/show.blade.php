@extends('layouts.portal')

@section('title', 'Detail reservasi · UniPath')

@section('content')
    <article class="shell events-page event-detail reservation-page">
        <a class="event-action" href="{{ route('portal.reservations.index') }}">
            <span aria-hidden="true">←</span> Kembali ke riwayat reservasi
        </a>
        <header class="events-heading">
            <h1>Reservasi #{{ $reservation->id }}</h1>
            @include('portal.reservations.status')
        </header>

        @php($purposes = \App\Services\ReservationWorkflow::PURPOSES + ['replacement_class' => 'Kelas pengganti'])
        <dl class="event-facts">
            <dt>Jadwal reservasi</dt>
            <dd>@include('portal.reservations.interval')</dd>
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
    </article>
@endsection
