@php
    $allowedTones = ['upcoming', 'live', 'past'];
    $allowedVariants = ['masthead', 'lead', 'compact'];

    $safeTone = isset($tone) && in_array($tone, $allowedTones, true) ? $tone : 'upcoming';
    $safeVariant = isset($variant) && in_array($variant, $allowedVariants, true) ? $variant : 'masthead';

    $startWib = isset($startsAt) && $startsAt instanceof \DateTimeInterface
        ? \Carbon\CarbonImmutable::instance($startsAt)->setTimezone(\App\Models\Event::TIMEZONE)->locale('id')
        : null;
    $endWib = isset($endsAt) && $endsAt instanceof \DateTimeInterface
        ? \Carbon\CarbonImmutable::instance($endsAt)->setTimezone(\App\Models\Event::TIMEZONE)->locale('id')
        : null;

    $isMultiDay = $startWib !== null && $endWib !== null && ! $startWib->isSameDay($endWib);
    $dayNumber = $startWib ? str_pad((string) $startWib->day, 2, '0', STR_PAD_LEFT) : '--';
    $monthYear = $startWib
        ? ($safeVariant === 'compact' ? $startWib->translatedFormat('M Y') : $startWib->translatedFormat('F Y'))
        : 'WIB';
    $isoDate = $startWib ? $startWib->toDateString() : null;
    $resolvedNote = isset($note) && filled($note)
        ? (string) $note
        : ($isMultiDay ? 'Kegiatan lintas hari · WIB' : 'Zona waktu WIB');
@endphp
<div class="ag-date-anchor ag-date-anchor--{{ $safeVariant }} ag-date-anchor--{{ $safeTone }}" data-ag-date-anchor="{{ $safeTone }}">
    @if ($isoDate)
        <time class="ag-date-anchor-day" datetime="{{ $isoDate }}">{{ $dayNumber }}</time>
    @else
        <span class="ag-date-anchor-day" aria-hidden="true">{{ $dayNumber }}</span>
    @endif
    <span class="ag-date-anchor-divider" aria-hidden="true"></span>
    <div class="ag-date-anchor-meta">
        <span class="ag-date-anchor-month">{{ $monthYear }}</span>
        @if (isset($timeSummary) && filled($timeSummary))
            <span class="ag-date-anchor-time">{{ $timeSummary }}</span>
        @elseif ($startWib && $endWib)
            <span class="ag-date-anchor-time">
                {{ $startWib->translatedFormat('j M Y, H.i') }} – {{ $endWib->translatedFormat($startWib->isSameDay($endWib) ? 'H.i' : 'j M Y, H.i') }} WIB
            </span>
        @endif
        @if ($safeVariant !== 'compact')
            <span class="ag-date-anchor-note">{{ $resolvedNote }}</span>
        @endif
    </div>
</div>
