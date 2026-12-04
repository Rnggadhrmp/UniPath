@php
    $start = $event->starts_at->setTimezone(\App\Models\Event::TIMEZONE)->locale('id');
    $end = $event->ends_at->setTimezone(\App\Models\Event::TIMEZONE)->locale('id');
@endphp
<time datetime="{{ $start->toIso8601String() }}">{{ $start->translatedFormat(($agendaDateShown ?? false) ? 'H.i' : 'j M Y, H.i') }}</time>
–
<time datetime="{{ $end->toIso8601String() }}">{{ $end->translatedFormat($start->isSameDay($end) ? 'H.i' : 'j M Y, H.i') }}</time>
WIB
