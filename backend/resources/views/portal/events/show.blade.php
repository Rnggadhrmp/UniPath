@extends('layouts.portal')

@section('title')
    {{ $event->title }} · UniPath
@endsection

@section('content')
    <article class="shell agenda-edition events-page campus-public event-detail">
        <a class="event-action campus-back" href="{{ route('portal.events.index', $event->ends_at->lt($now) ? ['periode' => 'lampau'] : []) }}">
            <span aria-hidden="true">←</span> Kembali ke agenda
        </a>
        <header class="events-heading">
            <p class="eyebrow">{{ $event->category }}</p>
            <h1>{{ $event->title }}</h1>
            @include('portal.events.status')
        </header>
        <div class="event-detail-grid">
            <section class="campus-facts" aria-labelledby="jadwal-acara">
                <h2 id="jadwal-acara">Jadwal dan lokasi</h2>
                <dl>
                    <dt>Waktu</dt>
                    <dd>@include('portal.events.time')</dd>
                    @if ($event->location)
                        <dt>Lokasi</dt>
                        <dd>{{ $event->location }}</dd>
                    @endif
                    @if ($event->organizer)
                        <dt>Penyelenggara</dt>
                        <dd>{{ $event->organizer }}</dd>
                    @endif
                </dl>
            </section>
            <section class="campus-reading" aria-labelledby="tentang-acara">
                <h2 id="tentang-acara">Tentang acara</h2>
                <p class="event-description">{{ filled($event->description) ? $event->description : 'Deskripsi acara belum tersedia.' }}</p>
                @if ($hasPoster)
                    <a class="event-action" href="{{ route('api.v1.events.poster', $event->public_id) }}">Lihat poster acara</a>
                @endif
            </section>
        </div>
    </article>
@endsection
