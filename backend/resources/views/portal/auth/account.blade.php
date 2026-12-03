@extends('layouts.portal')

@section('title', 'Akun saya · UniPath')

@section('content')
    <section class="shell events-page portal-auth-page" aria-labelledby="judul-akun">
        <header class="events-heading">
            <p class="eyebrow">Portal mahasiswa FT UNP</p>
            <h1 id="judul-akun">Akun saya</h1>
            <p class="intro">Ringkasan profil akun UniPath Anda.</p>
        </header>

        <dl class="event-facts">
            <dt>Nama</dt>
            <dd>{{ $name }}</dd>
            @if (filled($program))
                <dt>Program studi</dt>
                <dd>{{ $program }}</dd>
            @endif
            @if (filled($className))
                <dt>Kelas</dt>
                <dd>{{ $className }}</dd>
            @endif
        </dl>
    </section>
@endsection
