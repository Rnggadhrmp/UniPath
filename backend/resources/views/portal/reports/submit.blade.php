@extends('layouts.portal')

@section('title', 'Laporkan masalah fasilitas · UniPath')

@section('content')
    @php
        $fields = [
            'report_category_id' => ['label' => 'Kategori laporan'],
            'title' => ['label' => 'Judul laporan', 'type' => 'text', 'min' => 5, 'max' => 160],
            'location_detail' => ['label' => 'Keterangan lokasi', 'type' => 'text', 'max' => 255, 'help' => 'Tulis gedung, lantai, atau penanda terdekat.'],
            'description' => ['label' => 'Deskripsi laporan', 'type' => 'textarea', 'min' => 10, 'max' => 5000, 'help' => 'Jelaskan kondisi fasilitas dan dampaknya. Hindari memasukkan nomor telepon, NIM, atau data pribadi.'],
        ];
    @endphp
    <section class="care-v4 care-form" aria-labelledby="judul-laporan">
        <header>
            @include('portal.reports.back')
            <p class="care-kicker">Fasilitas &nbsp; / &nbsp; Laporan baru</p>
            <h1 id="judul-laporan">Laporkan masalah fasilitas</h1>
            <p>Admin akan memverifikasi laporan. Anda dapat mengikuti statusnya dari riwayat laporan.</p>
            <div class="care-art care-board" aria-hidden="true"></div>
            <p><strong>Jika ada bahaya langsung,</strong><br> hubungi petugas kampus.</p>
        </header>

        @if ($categories->isEmpty())
            <p class="up-feedback" data-tone="warning" role="status">{{ $error ?? 'Belum ada kategori laporan yang aktif. Coba kembali nanti.' }}</p>
        @else
            <div class="facility-layout">
                <form class="care-panel portal-report-form" method="post" action="{{ route('portal.reports.store') }}" data-portal-report-form>
                    @csrf
                    <input type="hidden" name="_submission" value="{{ $token }}">
                    @if ($issues->any() || $error)
                        @include('portal.form-errors', [
                            'heading' => $error ? 'Pengiriman laporan belum berhasil' : 'Periksa isian laporan',
                            'prefix' => 'laporan-',
                            'generalErrors' => $issues->get('form'),
                        ])
                    @endif

                    <h2>Informasi laporan</h2>
                    <p class="portal-report-guidance">Semua kolom wajib diisi.</p>
                    <div class="care-fields">
                        <fieldset class="facility-categories">
                            <legend>{{ $fields['report_category_id']['label'] }} <span aria-hidden="true">*</span></legend>
                            <div class="facility-category-options">
                                @foreach ($categories as $categoryId => $label)
                                    <label class="facility-category-option">
                                        <input type="radio" name="report_category_id" value="{{ $categoryId }}"
                                            id="laporan-report_category_id{{ $loop->first ? '' : '-'.$categoryId }}"
                                            required @checked((string) $categoryId === (string) ($values['report_category_id'] ?? ''))
                                            @if ($issues->has('report_category_id')) aria-invalid="true" aria-describedby="laporan-report_category_id-error" @endif>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @if ($issues->has('report_category_id'))
                                <p id="laporan-report_category_id-error" class="portal-auth-error">{{ $issues->first('report_category_id') }}</p>
                            @endif
                        </fieldset>
                        @foreach ($fields as $name => $field)
                            @continue($name === 'report_category_id')
                            @php
                                $id = 'laporan-'.$name;
                                $value = $values[$name] ?? '';
                                $invalid = $issues->has($name);
                                $describedBy = trim((isset($field['help']) ? $id.'-bantuan ' : '').($invalid ? $id.'-error' : ''));
                            @endphp
                            <div>
                                <label for="{{ $id }}">{{ $field['label'] }} <span aria-hidden="true">*</span></label>
                                @if (isset($field['help']))
                                    <p class="portal-report-help" id="{{ $id }}-bantuan">{{ $field['help'] }}</p>
                                @endif
                                @if ($field['type'] === 'textarea')
                                    <textarea id="{{ $id }}" name="{{ $name }}" rows="5" required minlength="{{ $field['min'] }}" maxlength="{{ $field['max'] }}"
                                        aria-describedby="{{ $describedBy }}" @if ($invalid) aria-invalid="true" @endif>{{ $value }}</textarea>
                                @else
                                    <input id="{{ $id }}" name="{{ $name }}" type="text" value="{{ $value }}" required maxlength="{{ $field['max'] }}"
                                        @if (isset($field['min'])) minlength="{{ $field['min'] }}" @endif
                                        @if ($invalid) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                                @endif
                                @if ($invalid)
                                    <p id="{{ $id }}-error" class="portal-auth-error">{{ $issues->first($name) }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="portal-report-actions">
                        <button class="care-action" type="submit">Kirim laporan</button>
                        <p role="status" data-portal-report-loading></p>
                    </div>
                </form>
            </div>
        @endif
    </section>
@endsection
