@php
    $allowedStatuses = [
        'live' => 'Sedang berlangsung',
        'upcoming' => 'Akan datang',
        'past' => 'Telah selesai',
    ];

    if (isset($event, $now) && isset($event->starts_at, $event->ends_at)) {
        if ($event->ends_at->lt($now)) {
            $resolvedStatus = 'past';
        } elseif ($event->starts_at->lte($now)) {
            $resolvedStatus = 'live';
        } else {
            $resolvedStatus = 'upcoming';
        }
    } elseif (isset($status) && is_string($status) && array_key_exists($status, $allowedStatuses)) {
        $resolvedStatus = $status;
    } else {
        $resolvedStatus = 'upcoming';
    }

    $statusLabel = $allowedStatuses[$resolvedStatus];
    $liveClass = $resolvedStatus === 'live' ? ' event-status-live' : '';
@endphp
<span class="event-status{{ $liveClass }} ag-status ag-status--{{ $resolvedStatus }}" data-ag-status="{{ $resolvedStatus }}">@if ($resolvedStatus === 'live')<span class="ag-status-dot" aria-hidden="true"></span>@endif{{ $statusLabel }}</span>
