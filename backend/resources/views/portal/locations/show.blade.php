@extends('layouts.portal')

@section('title')
    {{ $building['name'] }} · Lokasi kampus · UniPath
@endsection

@section('content')
    <article class="shell events-page location-edition campus-public">
        <a class="event-action campus-back" href="{{ route('portal.locations.index') }}"><span aria-hidden="true">←</span> Kembali ke daftar gedung</a>
        <header class="events-heading">
            <p class="eyebrow">Kode gedung {{ $building['code'] }}</p>
            <h1>{{ $building['name'] }}</h1>
            @if (filled($building['description']))
                <p class="event-description">{{ $building['description'] }}</p>
            @endif
        </header>
        <div class="location-layout">
            <section aria-labelledby="daftar-lantai">
                <h2 id="daftar-lantai">Lantai dan ruang</h2>
                @if ($floors->isEmpty())
                    <p class="agenda-message campus-empty">Belum ada informasi lantai yang tersedia untuk publik.</p>
                @else
                    <ul class="location-floors">
                        @foreach ($floors as $floor)
                            <li>
                                <h3>{{ $floor['label'] }}</h3>
                                @if ($floor['rooms']->isEmpty())
                                    <p>Belum ada informasi ruang yang tersedia untuk publik di lantai ini.</p>
                                @else
                                    <ul class="location-rooms">
                                        @foreach ($floor['rooms'] as $room)
                                            <li><strong>{{ $room['name'] }}</strong> <span>{{ $room['code'] }}</span></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @include('portal.locations.android')
        </div>
    </article>
@endsection
