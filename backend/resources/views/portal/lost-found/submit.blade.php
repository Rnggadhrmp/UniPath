@extends('layouts.portal')

@section('title', 'Laporkan Barang Hilang · UniPath')

@section('content')
    @php
        $fields = [
            'category' => ['label' => 'Kategori barang', 'type' => 'select'],
            'title' => ['label' => 'Nama barang', 'type' => 'text', 'min' => 4, 'max' => 160],
            'incident_date' => ['label' => 'Tanggal kejadian', 'type' => 'date', 'help' => 'Gunakan tanggal setempat (WIB). Tanggal tidak boleh melebihi hari ini.'],
            'location_description' => ['label' => 'Perkiraan lokasi', 'type' => 'text', 'min' => 3, 'max' => 255, 'help' => 'Sebutkan area umum tempat barang terakhir terlihat.'],
            'description' => ['label' => 'Deskripsi barang', 'type' => 'textarea', 'min' => 10, 'max' => 5000, 'help' => 'Jelaskan ciri umum seperti warna atau bahan. Simpan ciri pembuktian khusus untuk verifikasi.'],
        ];
    @endphp
    <section class="shell events-page portal-auth-page" aria-labelledby="judul-laporan">
        <a class="event-action" href="{{ route('portal.lost-found.mine') }}"><span aria-hidden="true">←</span> Kembali ke laporan saya</a>
        <header class="events-heading">
            <p class="eyebrow">Lost &amp; Found pribadi</p>
            <h1 id="judul-laporan">Laporkan Barang Hilang</h1>
            <p class="intro">Admin akan meninjau laporan sebelum isinya dapat tampil di daftar publik.</p>
        </header>

        <form class="portal-auth-form lost-item-form" method="post" action="{{ route('portal.lost-found.lost.store') }}" data-lost-item-form>
            @csrf
            <input type="hidden" name="_submission" value="{{ $token }}">
            @if ($issues->any() || $error)
                <div class="lost-item-error" role="alert" tabindex="-1" aria-labelledby="laporan-kendala" data-lost-item-error>
                    <h2 id="laporan-kendala">{{ $error ? 'Laporan belum dapat dikonfirmasi' : 'Periksa isian laporan' }}</h2>
                    @if ($error)
                        <p>{{ $error }}</p>
                    @endif
                    @foreach ($issues->get('form') as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                    @foreach ($fields as $name => $field)
                        @if ($issues->has($name))
                            <p><a href="#laporan-{{ $name }}">{{ $field['label'] }}</a></p>
                        @endif
                    @endforeach
                </div>
            @endif

            <div class="lost-item-guidance">
                <p>Semua kolom wajib diisi.</p>
                <p>Hindari nomor telepon, kontak pribadi, dan informasi identitas sensitif pada laporan.</p>
            </div>

            @foreach ($fields as $name => $field)
                @php
                    $id = 'laporan-'.$name;
                    $value = $values[$name] ?? '';
                    $invalid = $issues->has($name);
                    $describedBy = trim((isset($field['help']) ? $id.'-bantuan ' : '').($invalid ? $id.'-error' : ''));
                @endphp
                <div>
                    <label for="{{ $id }}">{{ $field['label'] }} <span aria-hidden="true">*</span></label>
                    @if (isset($field['help']))
                        <p class="lost-item-help" id="{{ $id }}-bantuan">{{ $field['help'] }}</p>
                    @endif
                    @if ($field['type'] === 'select')
                        <select id="{{ $id }}" name="{{ $name }}" required @if ($invalid) aria-invalid="true" @endif
                            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category => $label)
                                <option value="{{ $category }}" @selected($category === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @elseif ($field['type'] === 'textarea')
                        <textarea id="{{ $id }}" name="{{ $name }}" rows="5" required minlength="{{ $field['min'] }}" maxlength="{{ $field['max'] }}"
                            aria-describedby="{{ $describedBy }}" @if ($invalid) aria-invalid="true" @endif>{{ $value }}</textarea>
                    @else
                        <input id="{{ $id }}" name="{{ $name }}" type="{{ $field['type'] }}" value="{{ $value }}" required
                            @if ($field['type'] === 'date') max="{{ $today }}" @else minlength="{{ $field['min'] }}" maxlength="{{ $field['max'] }}" @endif
                            @if ($invalid) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                    @endif
                    @if ($invalid)
                        <p id="{{ $id }}-error" class="portal-auth-error">{{ $issues->first($name) }}</p>
                    @endif
                </div>
            @endforeach

            <div class="lost-item-actions">
                <button class="button" type="submit">Kirim laporan</button>
                <p role="status" data-lost-item-loading></p>
            </div>
        </form>
    </section>
@endsection
