@php
    $rawCode = is_string($code ?? null) ? trim($code) : '';
    $normalizedCode = strtoupper($rawCode);
    $variantMap = [
        'GDA' => 'dekanat',
        'DEKANAT' => 'dekanat',
        'TE' => 'elektro',
        'TM' => 'mesin',
        'TS' => 'sipil',
        'GLT' => 'lab',
        'LAB' => 'lab',
        'TI' => 'info',
        'OT' => 'oto',
        'EL' => 'elind',
    ];
    $variant = $variantMap[$normalizedCode] ?? 'generic';
    $showCodeBadge = (bool) ($showCodeBadge ?? true);
    $compact = (bool) ($compact ?? false);
@endphp

<div @class(['loc-thumb', 'loc-thumb-compact' => $compact]) data-loc-variant="{{ $variant }}" data-loc-illustrative="true">
    <span class="loc-thumb-plate" aria-hidden="true"></span>
    @if ($showCodeBadge && $rawCode !== '')
        <span class="loc-thumb-code" aria-hidden="true">{{ $rawCode }}</span>
    @endif
</div>
