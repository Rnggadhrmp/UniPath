@if ($event->ends_at->lt($now))
    <span class="event-status">Telah selesai</span>
@elseif ($event->starts_at->lte($now))
    <span class="event-status event-status-live">Sedang berlangsung</span>
@else
    <span class="event-status">Akan datang</span>
@endif
