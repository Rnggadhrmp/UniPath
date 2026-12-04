@extends('layouts.portal')

@section('title', 'Laporkan masalah fasilitas · UniPath')

@section('content')
    @php
        $fields = [
            'report_category_id' => ['label' => 'Kategori laporan', 'type' => 'select'],
            'title' => ['label' => 'Judul laporan', 'type' => 'text', 'min' => 5, 'max' => 160],
            'location_detail' => ['label' => 'Keterangan lokasi', 'type' => 'text', 'max' => 255, 'help' => 'Sebutkan gedung, lantai, atau penanda terdekat untuk membantu petugas menemukan lokasi.'],
            'description' => ['label' => 'Deskripsi laporan', 'type' => 'textarea', 'min' => 10, 'max' => 5000, 'help' => 'Jelaskan kondisi fasilitas dan dampaknya. Hindari memasukkan nomor telepon, NIM, atau data pribadi.'],
        ];
    @endphp
    <section class="shell events-page portal-auth-page" aria-labelledby="judul-laporan">
        <a class="event-action" href="{{ route('portal.reports.index') }}"><span aria-hidden="true">←</span> Kembali ke riwayat laporan</a>
        <header class="events-heading">
            <h1 id="judul-laporan">Laporkan masalah fasilitas</h1>
            <p class="intro">Admin akan memverifikasi laporan. Anda dapat mengikuti statusnya dari riwayat laporan.</p>
        </header>

        @if ($categories->isEmpty())
            <p class="agenda-message" role="status">{{ $error ?? 'Belum ada kategori laporan yang aktif. Coba kembali nanti.' }}</p>
        @else
            <form class="portal-auth-form portal-report-form" method="post" action="{{ route('portal.reports.store') }}" data-portal-report-form>
                @csrf
                <input type="hidden" name="_submission" value="{{ $token }}">
                @if ($issues->any() || $error)
                    <div class="portal-report-error" role="alert" tabindex="-1" aria-labelledby="laporan-kendala" data-portal-report-error>
                        <h2 id="laporan-kendala">{{ $error ? 'Pengiriman laporan belum berhasil' : 'Periksa isian laporan' }}</h2>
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

                <p class="portal-report-guidance">Semua kolom wajib diisi. Jika ada bahaya langsung, hubungi petugas kampus.</p>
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
                            <p class="portal-report-help" id="{{ $id }}-bantuan">{{ $field['help'] }}</p>
                        @endif
                        @if ($field['type'] === 'select')
                            <select id="{{ $id }}" name="{{ $name }}" required @if ($invalid) aria-invalid="true" aria-describedby="{{ $describedBy }}" @endif>
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $categoryId => $label)
                                    <option value="{{ $categoryId }}" @selected((string) $categoryId === (string) $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @elseif ($field['type'] === 'textarea')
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

                <div class="portal-report-actions">
                    <button class="button" type="submit">Kirim laporan</button>
                    <p role="status" data-portal-report-loading></p>
                </div>
            </form>
        @endif
    </section>
@endsection
