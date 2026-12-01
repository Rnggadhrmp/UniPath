@include('admin.partials.badge', [
    'label' => \App\Models\Event::STATUSES[$event->status],
    'tone' => $event->status === 'published' ? 'positive' : null,
])
