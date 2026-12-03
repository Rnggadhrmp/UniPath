@extends('layouts.portal')

@section('title', 'Agenda kampus · UniPath')

@section('content')
    <div class="shell events-page">
        <header class="events-heading">
            <p class="eyebrow">FT UNP</p>
            <h1>Agenda kampus</h1>
            <p class="intro">Lihat jadwal kegiatan yang sudah diterbitkan. Semua waktu ditampilkan dalam WIB.</p>
        </header>
        <nav class="event-filters" aria-label="Periode acara">
            <a href="{{ route('portal.events.index') }}" @if (! $past) aria-current="true" @endif>Akan datang dan berlangsung</a>
            <a href="{{ route('portal.events.index', ['periode' => 'lampau']) }}" @if ($past) aria-current="true" @endif>Acara lampau</a>
        </nav>

        @if ($events === null)
            <p class="agenda-message">Agenda belum bisa dimuat. Silakan coba lagi nanti.</p>
        @elseif ($events->isEmpty())
            <p class="agenda-message">
                @if ($events->onFirstPage())
                    {{ $past ? 'Belum ada acara lampau yang dipublikasikan.' : 'Belum ada acara mendatang atau berlangsung yang dipublikasikan.' }}
                @else
                    Tidak ada acara di halaman ini.
                @endif
            </p>
        @else
            <ul class="event-list event-results">
                @foreach ($events as $event)
                    <li class="event-row">
                        <div class="event-slot">
                            @include('portal.events.status')
                            <p>@include('portal.events.time')</p>
                        </div>
                        <div>
                            <p class="event-category">{{ $event->category }}</p>
                            <h2><a href="{{ route('portal.events.show', $event->public_id) }}">{{ $event->title }}</a></h2>
                            @if ($event->location)
                                <p>{{ $event->location }}</p>
                            @endif
                            @if ($event->organizer)
                                <p>Penyelenggara: {{ $event->organizer }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($events && $events->hasPages())
            <nav class="event-pagination" aria-label="Halaman daftar acara">
                @if ($events->previousPageUrl())
                    <a class="event-action" href="{{ $events->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                @endif
                <span>Halaman {{ $events->currentPage() }}</span>
                @if ($events->nextPageUrl())
                    <a class="event-action" href="{{ $events->nextPageUrl() }}" rel="next">Berikutnya</a>
                @endif
            </nav>
        @endif
    </div>
@endsection
