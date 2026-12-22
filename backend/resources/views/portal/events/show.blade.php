@extends('layouts.portal')

@section('title')
    {{ $event->title }} · UniPath
@endsection

@section('content')
    <x-portal.campus-motion />
    @php
        $isPast = $event->ends_at->lt($now);
        $isLive = ! $isPast && $event->starts_at->lte($now);
        $detailTone = $isPast ? 'past' : ($isLive ? 'live' : 'upcoming');

        $backUrl = route('portal.events.index', $isPast ? ['periode' => 'lampau'] : []);
        $backLabel = $isPast ? 'Kembali ke arsip agenda' : 'Kembali ke agenda';
        $posterUrl = ($hasPoster ?? false) ? route('api.v1.events.poster', $event->public_id) : null;
    @endphp

    <article class="agenda-edition ag-v4 ag-detail-page events-page campus-public event-detail" data-ag-detail-status="{{ $detailTone }}">
        <div class="ag-v4-shell">
            <x-portal.back-link :href="$backUrl">{{ $backLabel }}</x-portal.back-link>

            <div class="ag-detail-grid">
                <div class="ag-detail-poster-area">
                    @include('portal.events.partials.poster-stage', [
                        'posterUrl' => $posterUrl,
                        'alt' => 'Poster '.$event->title,
                        'date' => $event->starts_at,
                        'variant' => 'detail',
                        'tone' => $detailTone,
                        'category' => $event->category,
                        'eager' => true,
                        'showActionLink' => true,
                    ])
                </div>

                <div class="ag-detail-facts-area">
                    <div class="ag-meta-row">
                        @include('portal.events.partials.temporal-status', ['event' => $event, 'now' => $now])
                        @if (filled($event->category))
                            <span class="ag-category-chip">{{ $event->category }}</span>
                        @endif
                    </div>
                    @if (! $event->starts_at->copy()->setTimezone(\App\Models\Event::TIMEZONE)->isSameDay($event->ends_at->copy()->setTimezone(\App\Models\Event::TIMEZONE)))
                        <p class="ag-category-chip">Kegiatan lintas hari · WIB</p>
                    @endif
                    <h1 class="ag-detail-h1">{{ $event->title }}</h1>
                    @include('portal.events.partials.event-facts', [
                        'event' => $event,
                        'now' => $now,
                        'heading' => 'Jadwal dan lokasi',
                        'headingId' => 'jadwal-acara',
                        'includeStatus' => false,
                        'includeCategory' => false,
                    ])
                </div>

                <section class="ag-detail-reading" aria-labelledby="tentang-acara">
                    <div class="ag-reading-head">
                        <h2 id="tentang-acara" class="ag-reading-title">Tentang acara</h2>
                    </div>
                    <div class="ag-reading-body">
                        <p class="event-description ag-description">{{ filled($event->description) ? $event->description : 'Deskripsi acara belum tersedia.' }}</p>
                        @include('event-workflow.availability')
                    </div>
                </section>
            </div>
            <p class="ag-detail-footer-caption">
                {{ $isPast ? 'Arsip publik Agenda Kampus · FT UNP' : 'Informasi publik Agenda Kampus · FT UNP' }}
            </p>
        </div>
    </article>
@endsection
