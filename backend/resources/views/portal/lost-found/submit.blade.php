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
            'location_description' => ['label' => $isFound ? 'Lokasi ditemukan' : 'Lokasi terakhir terlihat', 'type' => 'text', 'min' => 3, 'max' => 255, 'help' => $isFound ? 'Sebutkan area umum tempat barang ditemukan.' : 'Sebutkan area umum tempat barang terakhir terlihat.'],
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
            <form class="lf-card portal-auth-form portal-report-form" method="post" @if(\App\Services\LostFoundMedia::enabled()) enctype="multipart/form-data" @endif action="{{ route('portal.lost-found.'.$reportType.'.store') }}" data-portal-report-form>
                @csrf
                <input type="hidden" name="_submission" value="{{ $token }}">
                @if ($issues->any() || $error)
                    @include('portal.form-errors', [
                        'heading' => $error ? 'Laporan belum dapat dikonfirmasi' : 'Periksa isian laporan',
                        'prefix' => 'laporan-',
                        'generalErrors' => array_merge($issues->get('form'), $issues->get('photos'), ...array_values($issues->get('photos.*'))),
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

                @if(\App\Services\LostFoundMedia::enabled())
                    @foreach(\App\Services\LostFoundMedia::LABELS as $key => $label)
                        <label>{{ $label }} (opsional)
                            <input type="text" name="{{ $key }}" value="{{ $values[$key] ?? '' }}" maxlength="{{ ['brand'=>80,'color'=>60,'features'=>300][$key] }}">
                        </label>
                        @if($issues->has($key)) <p role="alert">{{ $issues->first($key) }}</p> @endif
                    @endforeach
                    <section data-lf-upload>
                        <div class="lf-photo-heading">
                            <h3>Foto barang <small>(opsional)</small></h3>
                            <span role="status" data-lf-count></span>
                        </div>
                        <p>Hingga 3 foto JPG, PNG, atau WebP. Maksimal 5 MB per foto dan 4096 × 4096 piksel.</p>
                        <label class="lf-drop">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 6h5l2-3h4l2 3h5v14H3z"/><circle cx="12" cy="13" r="4"/></svg>
                            <b>Pilih foto atau seret ke sini</b>
                            <input type="file" accept="image/jpeg,image/png,image/webp" multiple name="photos[]">
                        </label>
                        <div class="lf-picks"></div>
                        <template data-lf-card>
                            <div class="lf-pick">
                                <img alt="">
                                <button type="button" data-replace>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10a8 8 0 0 1 14-4l2 2m0-5v5h-5M20 14a8 8 0 0 1-14 4l-2-2m0 5v-5h5"/></svg>
                                    <span>Ganti</span>
                                </button>
                                <button type="button" data-remove>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/></svg>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </template>
                        <template data-lf-slot>
                            <button type="button" class="lf-slot">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                Tambah foto
                            </button>
                        </template>
                        <p>Admin meninjau foto sebelum ditampilkan. Tutupi identitas, wajah, alamat, nomor kartu dan tanda kepemilikan rahasia.</p>
                        <progress max="100" hidden aria-label="Kemajuan unggahan"></progress>
                        <p role="alert" data-lf-error></p>
                    </section>
                @endif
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
