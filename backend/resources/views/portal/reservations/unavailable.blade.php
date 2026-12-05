@extends('layouts.portal')

@php($heading = ($serviceUnavailable ?? false) ? 'Riwayat reservasi belum bisa dimuat' : 'Reservasi tidak ditemukan')
@section('title', $heading.' · UniPath')

@section('content')
    <section class="shell student-service reservation-edition reservation-narrow">
        <header class="reservation-heading">
            <h1>{{ $heading }}</h1>
            <p class="intro">{{ ($serviceUnavailable ?? false) ? 'Silakan coba lagi nanti.' : 'Buka riwayat reservasi untuk melihat reservasi yang tersedia di akun Anda.' }}</p>
        </header>
        <a class="event-action" href="{{ route('portal.reservations.index') }}">Kembali ke riwayat reservasi</a>
    </section>
@endsection
