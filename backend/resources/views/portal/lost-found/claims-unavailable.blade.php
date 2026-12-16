@extends('layouts.portal')

@php($heading = ($serviceUnavailable ?? false) ? 'Klaim saya belum bisa dimuat' : 'Klaim tidak ditemukan')
@section('title', $heading.' · UniPath')

@section('content')
    <section class="shell events-page student-service lf-edition">
        <header class="events-heading lf-heading">
            <h1>{{ $heading }}</h1>
            <p class="intro">{{ ($serviceUnavailable ?? false) ? 'Silakan coba lagi nanti.' : 'Buka riwayat klaim untuk melihat klaim yang tersedia di akun ini.' }}</p>
            <nav class="event-filters" aria-label="Layanan Lost &amp; Found pribadi">
                <a href="{{ route('portal.lost-found.mine') }}">Laporan Saya</a>
                <a href="{{ route('portal.lost-found.claims') }}">Klaim Saya</a>
            </nav>
        </header>
        <x-portal.back-link :href="route('portal.lost-found.claims')">Kembali ke klaim saya</x-portal.back-link>
    </section>
@endsection
