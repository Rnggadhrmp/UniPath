@if($photo = \App\Services\ExhibitionDirectory::photo($room['code'], $room['name']))
    <figure class="ft-photo">
        <img src="{{ asset('images/rooms/'.$photo[($hero ?? false) ? 'detail' : 'thumb']) }}"
             loading="{{ ($hero ?? false) ? 'eager' : 'lazy' }}" alt="{{ $photo['classification'] }}"
             @class(['ft-portrait' => $info['photo_route']])>
        <figcaption>{{ $photo['classification'] }}</figcaption>
    </figure>
@endif
