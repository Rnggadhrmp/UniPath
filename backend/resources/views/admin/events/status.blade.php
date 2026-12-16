@if ($event->status === 'published')
    <span class="admin-badge admin-badge-positive">{{ \App\Models\Event::STATUSES[$event->status] }}</span>
@else
    <span class="admin-badge dash-badge-draft">{{ \App\Models\Event::STATUSES[$event->status] ?? $event->status }}</span>
@endif
