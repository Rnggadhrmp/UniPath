<div class="lf-visual">
@if ($photos)
    <section class="lf-photos" aria-label="Foto barang">
        <a class="lf-full" href="{{ \App\Services\ExhibitionDemo::mediaUrl('api.v1.lost-found.gallery', [$item->public_id, $photos[0]['id']]) }}">
            <img alt="Perbesar foto {{ $item->title }}" src="{{ \App\Services\ExhibitionDemo::mediaUrl('api.v1.lost-found.gallery', [$item->public_id, $photos[0]['id']]) }}">
        </a>
        <div>
            @foreach($photos as $image)
                <a data-slide href="{{ \App\Services\ExhibitionDemo::mediaUrl('api.v1.lost-found.gallery', [$item->public_id, $image['id']]) }}" aria-label="Foto {{ $loop->iteration }}">
                    <img width="68" height="68" loading="lazy" src="{{ \App\Services\ExhibitionDemo::mediaUrl('api.v1.lost-found.gallery', [$item->public_id, $image['id'], 'thumb'=>1]) }}" alt="">
                </a>
            @endforeach
        </div>
        <dialog aria-label="Foto ukuran penuh"><button type="button" aria-label="Tutup">×</button><img alt="{{ $item->title }}"><div><button type="button" aria-label="Foto sebelumnya">‹</button><button type="button" aria-label="Foto berikutnya">›</button></div></dialog>
    </section>
@endif
<div class="lf-folio" @if ($photos) hidden @endif>
    @include('portal.lost-found.illustration', ['category' => $item->category])
    <small>Ilustrasi kategori</small>
</div>
</div>
