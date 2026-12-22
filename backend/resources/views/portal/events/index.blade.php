@extends('layouts.portal')

@section('title', 'Agenda kampus · UniPath')

@section('content')
    <x-portal.campus-motion />
    @php
        $leadEvent = ($events !== null && $events->isNotEmpty()) ? $events->first() : null;
        $remainingEvents = ($events !== null && $events->count() > 1)
            ? $events->getCollection()->slice(1)->values()
            : collect();

        $dateGroups = [];
        $usedGroupIds = [];
        foreach ($remainingEvents as $item) {
            $groupMoment = ($past ? $item->ends_at : $item->starts_at)
                ->setTimezone(\App\Models\Event::TIMEZONE)
                ->locale('id');
            $dateKey = $groupMoment->toDateString();
            $lastIndex = count($dateGroups) - 1;

            if ($lastIndex >= 0 && $dateGroups[$lastIndex]['dateKey'] === $dateKey) {
                $dateGroups[$lastIndex]['events'][] = $item;
            } else {
                $baseId = ($past ? 'selesai-' : 'tgl-').$dateKey;
                $usedGroupIds[$baseId] = ($usedGroupIds[$baseId] ?? 0) + 1;
                $uniqueId = $usedGroupIds[$baseId] === 1 ? $baseId : $baseId.'-'.$usedGroupIds[$baseId];

                $dateGroups[] = [
                    'id' => $uniqueId,
                    'dateKey' => $dateKey,
                    'shortLabel' => $groupMoment->translatedFormat('j M'),
                    'fullShortLabel' => $groupMoment->translatedFormat('D, j M'),
                    'heading' => ($past ? 'Selesai ' : '').$groupMoment->translatedFormat('l, j F Y'),
                    'events' => [$item],
                ];
            }
        }

        $resolveTone = static function (\App\Models\Event $item) use ($now): string {
            if ($item->ends_at->lt($now)) {
                return 'past';
            }

            return $item->starts_at->lte($now) ? 'live' : 'upcoming';
        };
    @endphp

    <div class="agenda-edition ag-v4 ag-listing-page events-page campus-public" data-ag-period="{{ $past ? 'past' : 'upcoming' }}">
        <div class="ag-v4-shell">
        <header class="ag-masthead">
            <div class="ag-masthead-copy">
                <p class="ag-eyebrow">UniPath / Kegiatan kampus</p>
                <h1 class="ag-h1">{{ $past ? 'Arsip agenda kampus' : 'Agenda kampus' }}</h1>
            </div>
            <div class="ag-masthead-controls">
                <nav class="ag-period-nav" aria-label="Periode acara">
                    <a class="ag-period-tab" href="{{ route('portal.events.index') }}" @if (! $past) aria-current="true" @endif>Akan datang dan berlangsung</a>
                    <a class="ag-period-tab" href="{{ route('portal.events.index', ['periode' => 'lampau']) }}" @if ($past) aria-current="true" @endif>Acara lampau</a>
                </nav>
                @if($events !== null && \App\Models\EventRegistrationSetting::enabled())
                <nav class="ew-links" aria-label="Agenda mahasiswa"><a href="{{ route('agenda.form') }}">Ajukan Agenda</a><a href="{{ route('agenda.submissions') }}">Riwayat pengajuan</a><a href="{{ route('agenda.registrations') }}">Event Saya</a></nav>
                @endif
                <p class="ag-order-note">
                    {{ $past ? 'Urut selesai terbaru · maks. 8 acara per halaman' : 'Urut mulai terdekat · maks. 8 acara per halaman' }}
                </p>
            </div>
        </header>

        @if ($events === null)
            <section class="ag-state-panel ag-state-panel--error" aria-live="polite">
                <p class="ag-state-kicker">Gangguan sementara</p>
                <p class="ag-state-message">Agenda belum bisa dimuat. Silakan coba lagi nanti.</p>
                <div class="ag-state-actions">
                    <a class="ag-action ag-action--primary" href="{{ route('portal.events.index', $past ? ['periode' => 'lampau'] : []) }}">Muat ulang halaman</a>
                </div>
            </section>
        @elseif ($events->isEmpty())
            <section class="ag-state-panel" aria-live="polite">
                    @include('portal.events.partials.art')
                <p class="ag-state-kicker">{{ $events->onFirstPage() ? ($past ? 'Arsip kosong' : 'Belum ada jadwal aktif') : 'Halaman tidak berisi' }}</p>
                <p class="ag-state-message">
                    @if ($events->onFirstPage())
                        {{ $past ? 'Belum ada acara lampau yang dipublikasikan.' : 'Belum ada acara mendatang atau berlangsung yang dipublikasikan.' }}
                    @else
                        Tidak ada acara di halaman ini.
                    @endif
                </p>
                <div class="ag-state-actions">
                    @if (! $events->onFirstPage())
                        <x-portal.back-link :href="route('portal.events.index', $past ? ['periode' => 'lampau'] : [])">Kembali ke halaman pertama</x-portal.back-link>
                    @elseif ($past)
                        <a class="ag-action ag-action--secondary" href="{{ route('portal.events.index') }}">Lihat agenda aktif</a>
                    @else
                        <a class="ag-action ag-action--secondary" href="{{ route('portal.events.index', ['periode' => 'lampau']) }}">Lihat acara lampau</a>
                    @endif
                </div>
            </section>
        @else
            @php
                $leadTone = $resolveTone($leadEvent);
                $leadDate = ($past ? $leadEvent->ends_at : $leadEvent->starts_at);
                $leadPosterUrl = (bool) $leadEvent->getAttribute('has_poster')
                    ? route('api.v1.events.poster', $leadEvent->public_id)
                    : null;
            @endphp

            <section class="ag-lead-band" aria-labelledby="ag-lead-heading">
                <article class="ag-lead-card ag-lead-card--{{ $leadTone }}" data-ag-lead-event>
                    <div class="ag-lead-visual">
                        @include('portal.events.partials.poster-stage', [
                            'posterUrl' => $leadPosterUrl,
                            'alt' => 'Poster '.$leadEvent->title,
                            'date' => $leadDate,
                            'variant' => 'lead',
                            'tone' => $leadTone,
                            'category' => $leadEvent->category,
                            'eager' => true,
                        ])
                    </div>

                    <div class="ag-lead-body">

                        <div class="ag-meta-row">
                            @include('portal.events.partials.temporal-status', ['event' => $leadEvent, 'now' => $now])
                            @if (filled($leadEvent->category))
                                <span class="ag-category-chip">{{ $leadEvent->category }}</span>
                            @endif
                        </div>

                        <h2 id="ag-lead-heading" class="ag-lead-title">
                            <a class="ag-lead-title-link" href="{{ route('portal.events.show', $leadEvent->public_id) }}">{{ $leadEvent->title }}</a>
                        </h2>

                        <div class="ag-lead-meta">
                            <p class="ag-lead-time">@include('portal.events.partials.icon', ['name' => 'calendar', 'size' => 22]) @include('portal.events.time', ['event' => $leadEvent])</p>
                            @if (filled($leadEvent->location))
                                <p class="ag-lead-detail">
                                    @include('portal.events.partials.icon', ['name' => 'map-pin', 'size' => 15])
                                    <span>{{ $leadEvent->location }}</span>
                                </p>
                            @endif
                            @if (filled($leadEvent->organizer))
                                <p class="ag-lead-organizer">Penyelenggara: {{ $leadEvent->organizer }}</p>
                            @endif
                        </div>

                        <div class="ag-lead-footer">
                            <a class="ag-action {{ $past ? 'ag-action--secondary' : 'ag-action--primary' }}" href="{{ route('portal.events.show', $leadEvent->public_id) }}">
                                <span>{{ $past ? 'Lihat arsip acara' : 'Lihat detail acara' }}</span>
                                @include('portal.events.partials.icon', ['name' => 'arrow-right', 'size' => 15])
                            </a>
                        </div>
                    </div>

                    <div class="ag-lead-date-col">
                        @include('portal.events.partials.date-anchor', [
                            'startsAt' => $leadDate,
                            'endsAt' => $leadEvent->ends_at,
                            'tone' => $leadTone,
                            'variant' => 'lead',
                        ])
                    </div>
                </article>
            </section>

            @if ($dateGroups !== [])
                <div class="ag-timeline-workspace">
                    <details class="ag-index-column">
                    <summary>Indeks tanggal</summary>
                        <nav class="ag-date-index" aria-label="Indeks tanggal di halaman ini">
                            <p class="ag-index-heading">Indeks tanggal halaman ini</p>
                            <ul class="ag-index-list">
                                @foreach ($dateGroups as $group)
                                    @php
                                        $groupCount = count($group['events']);
                                    @endphp
                                    <li class="ag-index-item">
                                        <a class="ag-anchor-link" href="#{{ $group['id'] }}">
                                            <span class="ag-anchor-date">{{ $group['fullShortLabel'] }}</span>
                                            <span class="ag-anchor-count">{{ $groupCount }} {{ $past ? 'arsip' : 'acara' }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="ag-index-note">
                                {{ $past
                                    ? 'Dikelompokkan berdasarkan tanggal selesai (WIB) mengikuti urutan server.'
                                    : 'Dikelompokkan berdasarkan tanggal mulai (WIB) mengikuti urutan server.' }}
                            </p>
                        </nav>
                    </details>

                    <div class="ag-stream-column">
                        @foreach ($dateGroups as $group)
                            @php
                                $groupCount = count($group['events']);
                            @endphp
                            <section id="{{ $group['id'] }}" class="ag-date-group ag-anchor-target" aria-labelledby="heading-{{ $group['id'] }}">
                                <header class="ag-date-group-head">
                                    <h2 id="heading-{{ $group['id'] }}" class="ag-date-group-title" aria-label="{{ $group['heading'] }}">{{ $group['shortLabel'] }} <small>{{ substr($group['dateKey'], 0, 4) }}</small></h2>
                                    <span class="ag-date-group-badge">{{ $groupCount }} {{ $past ? 'arsip' : 'acara' }}</span>
                                </header>

                                <ul class="ag-event-list">
                                    @foreach ($group['events'] as $event)
                                        @php
                                            $rowTone = $resolveTone($event);
                                            $rowDate = ($past ? $event->ends_at : $event->starts_at);
                                            $rowPosterUrl = (bool) $event->getAttribute('has_poster')
                                                ? route('api.v1.events.poster', $event->public_id)
                                                : null;
                                        @endphp
                                        <li class="event-row ag-event-row">
                                            <div class="ag-row-time">
                                                <p class="ag-row-time-text">
                                                    @include('portal.events.time', ['event' => $event, 'agendaDateShown' => ! $past])
                                                </p>
                                                @include('portal.events.partials.temporal-status', ['event' => $event, 'now' => $now])
                                            </div>

                                            <div class="ag-row-main">
                                                @if (filled($event->category))
                                                    <p class="ag-row-category">{{ $event->category }}</p>
                                                @endif
                                                <h3 class="ag-row-title">
                                                    <a class="ag-row-title-link" href="{{ route('portal.events.show', $event->public_id) }}">{{ $event->title }}</a>
                                                </h3>
                                                @if (filled($event->location) || filled($event->organizer))
                                                    <div class="ag-row-meta">
                                                        @if (filled($event->location))
                                                            <p class="ag-row-location">{{ $event->location }}</p>
                                                        @endif
                                                        @if (filled($event->organizer))
                                                            <p class="ag-row-organizer">Penyelenggara: {{ $event->organizer }}</p>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="ag-row-aside">
                                                @include('portal.events.partials.poster-stage', [
                                                    'posterUrl' => $rowPosterUrl,
                                                    'alt' => 'Poster '.$event->title,
                                                    'date' => $rowDate,
                                                    'variant' => 'thumb',
                                                    'tone' => $rowTone,
                                                    'eager' => false,
                                                ])
                                                <a class="ag-action ag-action--secondary ag-row-cta" href="{{ route('portal.events.show', $event->public_id) }}">
                                                    <span>{{ $past ? 'Lihat arsip acara' : 'Lihat detail acara' }}</span>
                                                    @include('portal.events.partials.icon', ['name' => 'arrow-right', 'size' => 14])
                                                </a>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        @if ($events !== null && $events->hasPages())
            <div class="ag-pagination-wrap">
                <p class="ag-pagination-note">Maks. 8 acara per halaman</p>
                @include('portal.public-pagination', ['paginator' => $events, 'label' => 'Halaman daftar acara'])
            </div>
        @endif
        </div>
    </div>
@endsection
