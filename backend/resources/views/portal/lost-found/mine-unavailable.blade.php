@extends('layouts.portal')

@php($heading = ($serviceUnavailable ?? false) ? 'Laporan Lost & Found saya belum bisa dimuat' : 'Laporan tidak ditemukan')
@section('title', $heading.' · UniPath')

@section('content')
    <section class="shell events-page student-service lf-edition">
        <header class="events-heading lf-heading">
            <h1>{{ $heading }}</h1>
            <p class="intro">{{ ($serviceUnavailable ?? false) ? 'Silakan coba lagi nanti.' : 'Buka laporan pribadi Anda untuk melihat laporan yang tersedia di akun ini.' }}</p>
        </header>
        <x-portal.back-link :href="route('portal.lost-found.mine')">Kembali ke laporan saya</x-portal.back-link>
    </section>
@endsection
