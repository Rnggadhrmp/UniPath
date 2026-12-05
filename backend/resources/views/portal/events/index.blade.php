@extends('layouts.portal')

@section('title', 'Agenda kampus · UniPath')

@section('content')
    <div class="shell agenda-edition events-page campus-public">
        <header class="events-heading">
            <p class="eyebrow">Agenda FT UNP</p>
            <h1>Agenda kampus</h1>
            <p class="intro">Lihat jadwal kegiatan yang sudah diterbitkan. Semua waktu ditampilkan dalam WIB.</p>
        </header>
        <nav class="event-filters" aria-label="Periode acara">
            <a href="{{ route('portal.events.index') }}" @if (! $past) aria-current="true" @endif>Akan datang dan berlangsung</a>
            <a href="{{ route('portal.events.index', ['periode' => 'lampau']) }}" @if ($past) aria-current="true" @endif>Acara lampau</a>
        </nav>

        @if ($events === null)
            <p class="agenda-message campus-empty">Agenda belum bisa dimuat. Silakan coba lagi nanti.</p>
        @elseif ($events->isEmpty())
            <p class="agenda-message campus-empty">
                @if ($events->onFirstPage())
                    {{ $past ? 'Belum ada acara lampau yang dipublikasikan.' : 'Belum ada acara mendatang atau berlangsung yang dipublikasikan.' }}
                @else
                    Tidak ada acara di halaman ini.
                @endif
            </p>
        @else
            <ul class="event-list event-results campus-agenda">
                @foreach ($events as $event)
                    @php
                        $date = $event->starts_at->setTimezone(\App\Models\Event::TIMEZONE)->locale('id');
                    @endphp
                    <li class="event-row">
                        <time class="campus-agenda-date" datetime="{{ $date->toDateString() }}">
                            <strong>{{ $date->day }}</strong>
                            <span>{{ $date->translatedFormat('M Y') }}</span>
                        </time>
                        <div>
                            <div class="campus-meta">
                                @include('portal.events.status')
                                <span>{{ $event->category }}</span>
                            </div>
                            <h2><a href="{{ route('portal.events.show', $event->public_id) }}">{{ $event->title }}</a></h2>
                        </div>
                        <div class="agenda-schedule">
                            <p>@include('portal.events.time', ['agendaDateShown' => true])</p>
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

        @include('portal.public-pagination', ['paginator' => $events, 'label' => 'Halaman daftar acara'])
    </div>
@endsection
