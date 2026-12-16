@php
    $allowedStates = ['missing', 'unavailable', 'past'];
    $allowedVariants = ['lead', 'detail', 'thumb'];

    $safeState = isset($state) && in_array($state, $allowedStates, true) ? $state : 'missing';
    $safeVariant = isset($variant) && in_array($variant, $allowedVariants, true) ? $variant : 'detail';

    $dateWib = isset($date) && $date instanceof \DateTimeInterface
        ? \Carbon\CarbonImmutable::instance($date)->setTimezone(\App\Models\Event::TIMEZONE)->locale('id')
        : null;

    $dayNumber = $dateWib ? str_pad((string) $dateWib->day, 2, '0', STR_PAD_LEFT) : 'FT';
    $monthShort = $dateWib ? mb_strtoupper($dateWib->translatedFormat('M')) : 'UNP';
    $monthYear = $dateWib ? mb_strtoupper($dateWib->translatedFormat('M Y')) : 'FT UNP';

    $kickerMap = [
        'missing' => 'TANPA POSTER',
        'unavailable' => 'POSTER TIDAK TERSEDIA',
        'past' => 'ARSIP TANPA POSTER',
    ];
@endphp
<div class="ag-poster-fallback ag-poster-fallback--{{ $safeVariant }} ag-poster-fallback--{{ $safeState }}" data-ag-poster-fallback="{{ $safeState }}">
    @include('portal.events.partials.art')
    @if ($safeVariant === 'thumb')
        <span class="ag-poster-fallback-date">{{ $dayNumber }}</span>
        <span class="ag-poster-fallback-month">{{ $safeState === 'unavailable' ? 'N/A' : $monthShort }}</span>
    @else
        <p class="ag-poster-fallback-kicker">{{ $kickerMap[$safeState] }}</p>
        <span class="ag-poster-fallback-date">{{ $dayNumber }} {{ $monthYear }}</span>
        @if (isset($category) && filled($category))
            <span class="ag-poster-fallback-month">{{ $category }}</span>
        @endif
        @if (isset($timeSummary) && filled($timeSummary))
            <p class="ag-poster-fallback-copy">{{ $timeSummary }}</p>
        @endif
    @endif
</div>
