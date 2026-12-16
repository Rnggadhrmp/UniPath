@extends('layouts.portal')

@section('title', 'Batalkan pengajuan · UniPath')

@section('content')
    <section class="room-v4 rv-cancel reservation-narrow" aria-labelledby="judul-batal">
        <x-portal.back-link :href="route('portal.reservations.show', $reservation->id)">Kembali ke detail reservasi</x-portal.back-link>
        <header class="reservation-heading">
            <h1 id="judul-batal">Batalkan pengajuan #{{ $reservation->id }}?</h1>
            <p class="intro">@include('portal.reservations.interval')</p>
        </header>
        @isset($error)
            <p class="portal-form-error" role="alert" tabindex="-1" data-portal-form-error>{{ $error }}</p>
        @endisset
        @if (! ($transitionRejected ?? false) && in_array('cancelled', \App\Services\ReservationWorkflow::next($reservation->status), true))
            <form class="rv-panel" method="post" action="{{ route('portal.reservations.cancel', $reservation->id) }}"
                data-portal-report-form data-submission-message="Pembatalan sedang diproses.">
                @csrf
                <label class="reservation-confirmation">
                    <input type="checkbox" name="confirmation" value="1" required>
                    Saya ingin membatalkan pengajuan ini.
                </label>
                <div class="portal-report-actions">
                    <button class="rv-button rv-danger" type="submit">Batalkan pengajuan</button>
                    <p role="status" data-portal-report-loading></p>
                </div>
            </form>
        @endif
    </section>
@endsection
