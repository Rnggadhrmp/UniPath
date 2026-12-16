@extends('layouts.portal')

@section('title')
    {{ $title }} · UniPath
@endsection

@section('content')
    <section class="shell events-page portal-auth-page" aria-labelledby="judul-status-akun">
        <header class="events-heading">
            <p class="eyebrow">Portal mahasiswa FT UNP</p>
            <h1 id="judul-status-akun">{{ $title }}</h1>
            <p class="intro">{{ $message }}</p>
        </header>
        @guest('student')
            <x-portal.back-link :href="route('portal.login')">Kembali ke halaman masuk</x-portal.back-link>
        @else
            <x-portal.back-link :href="route('portal.home')">Kembali ke beranda</x-portal.back-link>
        @endguest
    </section>
@endsection
