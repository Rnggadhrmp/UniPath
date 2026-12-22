<li class="ft-room" id="ruang-{{ $room['code'] }}" data-category="{{ $info['category'] }}" data-featured="{{ (int) $info['featured'] }}">
    <a class="ft-photo-link" href="{{ route('portal.locations.room', [$building['code'], $room['id']] + $returnQuery) }}">
        @include('portal.locations.photo')
        <div class="ft-title">
            <small>{{ $room['code'] }} · {{ $info['category'] }} · {{ $floor['label'] }}</small>
            <strong>{{ $room['name'] }}</strong>
        </div>
        <p>{{ $info['description'] }}</p>
        <span>Lihat detail ruangan →</span>
    </a>
</li>
