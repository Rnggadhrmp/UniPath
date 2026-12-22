@php
    $photos = $item->gallery(false);
    $publicIds = $isPubliclyVisible ? array_column($item->gallery(), 'id') : [];
    $pending = $item->status === 'submitted';
    $formId = $pending ? 'lf-moderate' : 'lf-visibility';
    $numbers = array_flip(array_column($item->item_media['images'] ?? [], 'id'));
@endphp
@if ($item->item_media['images'] ?? [])
<section class="dash-card lf-review" id="kelola-foto" aria-labelledby="lf-review-title">
    <h2 id="lf-review-title">{{ $isPubliclyVisible ? 'Kelola Foto' : 'Tinjau foto barang' }}</h2>
    <p>{{ count($numbers) }} diunggah · {{ count($publicIds) }} publik · {{ count($photos) - count($publicIds) }} privat
        @if (count($numbers) > count($photos)) · {{ count($numbers) - count($photos) }} dihapus @endif
    </p>
    @if (($pending || $isPubliclyVisible) && $photos)
        <p>Foto yang dicentang akan terlihat oleh semua orang. Buka setiap foto dan batalkan centang jika terlihat identitas, alamat, kontak, atau bukti kepemilikan. Foto utama tampil di direktori.</p>
    @else
        <p>Foto tidak dapat diterbitkan saat laporan tidak tersedia untuk publik.</p>
    @endif
    <div class="lf-review-grid">
        @foreach ($photos as $image)
            @php
                $id = $image['id'];
                $n = $numbers[$id] + 1;
                $selected = $pending || in_array($id, $publicIds, true);
            @endphp
            <div class="lf-review-tile">
                <a href="{{ route('admin.lost-found.review-image', [$item, $id]) }}" data-photo-preview target="_blank" rel="noopener">
                    <img src="{{ route('admin.lost-found.review-image', [$item, $id, 'thumb' => 1]) }}" alt="Perbesar foto {{ $n }}">
                    Perbesar foto {{ $n }}
                </a>
                <strong>{{ in_array($id, $publicIds, true) ? 'Publik' : 'Privat' }}</strong>
                @if ($pending || $isPubliclyVisible)
                    <label><input type="checkbox" form="{{ $formId }}" name="approved_images[]" value="{{ $id }}" @checked($selected)> Terbitkan foto {{ $n }}</label>
                    <label><input type="radio" form="{{ $formId }}" name="main_image" value="{{ $id }}" @checked($id === ($publicIds[0] ?? null))> Foto utama</label>
                @endif
                <details>
                    <summary>Hapus berkas permanen</summary>
                    <form action="{{ route('admin.lost-found.remove-image', [$item, $id]) }}" method="post">
                        @csrf
                        @method('DELETE')
                        <label>Alasan menghapus foto {{ $n }} <input class="admin-field" name="reason" required minlength="5" maxlength="300"></label>
                        <button class="admin-action" type="submit">Hapus foto {{ $n }}</button>
                    </form>
                </details>
            </div>
        @endforeach
    </div>
    @if ($isPubliclyVisible && $photos)
        <form id="lf-visibility" method="post" action="{{ route('admin.lost-found.photos', $item) }}">
            @csrf
            @method('PATCH')
            @include('admin.lost-found.review-confirmation')
            <button type="submit" class="admin-action admin-action-primary">Simpan visibilitas foto</button>
        </form>
    @elseif ($pending && $photos)
        <a class="admin-action" href="#lf-moderate">Lanjut ke keputusan laporan</a>
    @endif
    <details>
        <summary>Riwayat foto</summary>
        @foreach ($item->item_media['photo_history'] ?? [] as $change)
            <p>{{ \Carbon\Carbon::parse($change['at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · Admin #{{ $change['actor'] }} · Urutan foto publik
                @foreach (['before', 'after'] as $side)
                    {{ collect($change[$side])->map(fn ($key) => $numbers[$key] + 1)->join(', ') ?: 'Tidak ada' }}
                    @if ($loop->first) → @endif
                @endforeach
            </p>
        @endforeach
        @foreach ($item->item_media['images'] as $image)
            @isset($image['removed_at'])
                <p>Foto {{ $loop->iteration }} dihapus oleh Admin #{{ $image['removed_by'] }} · {{ $image['removed_at'] }} · {{ $image['reason'] }}</p>
            @endisset
        @endforeach
    </details>
    <dialog aria-label="Pratinjau foto barang"><form method="dialog"><button class="admin-action">Tutup</button></form><img alt=""></dialog>
</section>
@endif
