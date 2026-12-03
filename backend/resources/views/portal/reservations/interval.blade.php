@php
    $start = $reservation->starts_at->copy()->setTimezone('Asia/Jakarta')->locale('id');
    $end = $reservation->ends_at->copy()->setTimezone('Asia/Jakarta')->locale('id');
@endphp
<time datetime="{{ $start->toIso8601String() }}">{{ $start->translatedFormat('j F Y, H.i') }}</time>
–
<time datetime="{{ $end->toIso8601String() }}">{{ $end->isSameDay($start) ? $end->format('H.i') : $end->translatedFormat('j F Y, H.i') }}</time> WIB
