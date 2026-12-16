@extends('layouts.portal')

@php
    $isFound = $reportType === 'found';
    $heading = $isFound ? 'Laporkan Barang Ditemukan' : 'Laporkan Barang Hilang';
@endphp

@section('title', $heading.' · UniPath')

@section('content')
    @php
        $fields = [
            'category' => ['label' => 'Kategori barang', 'type' => 'select'],
            'incident_date' => ['label' => 'Tanggal kejadian', 'type' => 'date', 'help' => $isFound ? 'Isi tanggal saat barang ditemukan dalam WIB. Tanggal tidak boleh melebihi hari ini.' : 'Gunakan tanggal setempat (WIB). Tanggal tidak boleh melebihi hari ini.'],
            'title' => ['label' => 'Nama barang', 'type' => 'text', 'min' => 4, 'max' => 160],
            'location_description' => ['label' => 'Perkiraan lokasi', 'type' => 'text', 'min' => 3, 'max' => 255, 'help' => $isFound ? 'Sebutkan area umum tempat barang ditemukan.' : 'Sebutkan area umum tempat barang terakhir terlihat.'],
            'description' => ['label' => 'Deskripsi barang', 'type' => 'textarea', 'min' => 10, 'max' => 5000, 'help' => $isFound ? 'Jelaskan ciri umum seperti warna atau bahan.' : 'Jelaskan ciri umum seperti warna atau bahan. Simpan ciri pembuktian khusus untuk verifikasi.'],
        ];
    @endphp
    <section class="shell events-page student-service student-form-page lf-edition" aria-labelledby="judul-laporan">
        <x-portal.back-link :href="route('portal.lost-found.mine')">Kembali ke laporan saya</x-portal.back-link>
        <header class="events-heading lf-heading">
            <p class="eyebrow">Barang hilang dan temuan</p>
            <h1 id="judul-laporan">{{ $heading }}</h1>
            <p class="intro">{{ $isFound ? 'Nama barang, deskripsi, dan perkiraan lokasi dapat tampil di daftar publik setelah Admin meninjau dan memublikasikan laporan.' : 'Admin akan meninjau laporan sebelum isinya dapat tampil di daftar publik.' }}</p>
            <div class="lf-folio">
                @include('portal.lost-found.illustration', ['category' => 'keys', 'secondary' => 'dokumen'])
                <small>Ilustrasi kategori</small>
            </div>
        </header>

        <div class="lf-form-layout">
            <form class="lf-card portal-auth-form portal-report-form" method="post" action="{{ route('portal.lost-found.'.$reportType.'.store') }}" data-portal-report-form>
                @csrf
                <input type="hidden" name="_submission" value="{{ $token }}">
                @if ($issues->any() || $error)
                    @include('portal.form-errors', [
                        'heading' => $error ? 'Laporan belum dapat dikonfirmasi' : 'Periksa isian laporan',
                        'prefix' => 'laporan-',
                        'generalErrors' => $issues->get('form'),
                    ])
                @endif

                <h2>Formulir laporan</h2>
                <p class="portal-report-guidance">Semua kolom wajib diisi.</p>

                <div class="student-fields">
                    @foreach ($fields as $name => $field)
                        @php
                            $id = 'laporan-'.$name;
                            $value = $values[$name] ?? '';
                            $invalid = $issues->has($name);
                            $privacyHelp = $name === 'description' ? 'laporan-privasi ' : '';
                            $describedBy = trim((isset($field['help']) ? $id.'-bantuan ' : '').$privacyHelp.($invalid ? $id.'-error' : ''));
                        @endphp
                        <div @class(['student-field-wide' => ! in_array($name, ['category', 'incident_date'], true)])>
                            <label for="{{ $id }}">{{ $field['label'] }} <span aria-hidden="true">*</span></label>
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
                            @if (isset($field['help']))
                                <p class="portal-report-help" id="{{ $id }}-bantuan">{{ $field['help'] }}</p>
                            @endif
                            @if ($invalid)
                                <p id="{{ $id }}-error" class="portal-auth-error">{{ $issues->first($name) }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="portal-report-actions">
                    <button class="button" type="submit">Kirim laporan</button>
                    <p role="status" data-portal-report-loading></p>
                </div>
            </form>
            <aside class="lf-card lf-guidance" aria-labelledby="lf-privacy-title">
                <h2 id="lf-privacy-title">Panduan privasi</h2>
                <p id="laporan-privasi">Jangan cantumkan nomor telepon, kontak pribadi, nomor seri, kata sandi, PIN, nomor identitas, atau pengenal sensitif lainnya. Simpan ciri yang hanya diketahui pemilik untuk verifikasi secara privat.</p>
            </aside>
        </div>
    </section>
@endsection
