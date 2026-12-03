@if ($date)
    @php($localDate = $date->copy()->setTimezone('Asia/Jakarta')->locale('id'))
    <time datetime="{{ $localDate->toIso8601String() }}">{{ $localDate->translatedFormat('j F Y, H.i') }} WIB</time>
@else
    Tanggal tidak tersedia
@endif
