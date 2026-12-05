@extends('layouts.portal')

@section('title', 'Ajukan reservasi ruangan · UniPath')

@section('content')
    @php
        $fields = [
            'date' => ['label' => 'Tanggal', 'type' => 'date'],
            'start_time' => ['label' => 'Waktu mulai (WIB)', 'type' => 'time'],
            'end_time' => ['label' => 'Waktu selesai (WIB)', 'type' => 'time'],
            'participant_count' => ['label' => 'Jumlah peserta', 'type' => 'number'],
            'purpose' => ['label' => 'Tujuan pengajuan', 'type' => 'select'],
        ];
    @endphp
    <section class="shell student-service reservation-edition" aria-labelledby="judul-reservasi">
        <a class="event-action student-back" href="{{ route('portal.classrooms.index') }}">
            <span aria-hidden="true">←</span> Kembali ke pencarian ruang
        </a>
        <header class="reservation-heading">
            <p class="eyebrow">Reservasi ruangan</p>
            <h1 id="judul-reservasi">Ajukan reservasi</h1>
            <p>Lengkapi pengajuan untuk ruang dan jadwal pilihan Anda.</p>
        </header>

        <section class="reservation-card reservation-room" aria-labelledby="ruang-dipilih">
            <p class="eyebrow">Ruang dipilih</p>
            <h2 id="ruang-dipilih">{{ $room->name }}</h2>
            <p>{{ $room->floor->building->name }} · {{ $room->floor->label }}</p>
        </section>

        <div class="reservation-layout">
            <form class="portal-auth-form portal-report-form reservation-card" method="post" action="{{ route('portal.reservations.store', $room->id) }}"
                data-portal-report-form data-submission-message="Pengajuan reservasi sedang dikirim.">
                @csrf
                <input type="hidden" name="_submission" value="{{ $token }}">
                <h2>Detail pengajuan</h2>
                @if ($issues->any())
                    @include('portal.form-errors', [
                        'heading' => 'Periksa pengajuan reservasi',
                        'prefix' => 'reservasi-',
                        'generalErrors' => [...$issues->get('form'), ...$issues->get('reservation')],
                        'error' => null,
                    ])
                @endif
                <p class="portal-report-guidance">Isi semua kolom. Tanggal dan waktu mengikuti WIB.</p>
                <div class="student-fields">
                    @foreach ($fields as $name => $field)
                        <div @class(['student-field-wide' => $field['type'] !== 'time'])>
                            <label for="reservasi-{{ $name }}">{{ $field['label'] }}</label>
                            @if ($name === 'purpose')
                                <select id="reservasi-{{ $name }}" name="{{ $name }}" required
                                    @if ($issues->has($name)) aria-invalid="true" aria-describedby="reservasi-{{ $name }}-error" @endif>
                                    <option value="">Pilih tujuan</option>
                                    @foreach ($purposes as $purpose => $label)
                                        <option value="{{ $purpose }}" @selected(($values[$name] ?? null) === $purpose)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="reservasi-{{ $name }}" name="{{ $name }}" type="{{ $field['type'] }}" value="{{ $values[$name] ?? '' }}" required
                                    @if ($name === 'participant_count') min="1" max="{{ min(65535, $room->capacity ?? 65535) }}" aria-describedby="reservasi-kapasitas{{ $issues->has($name) ? ' reservasi-'.$name.'-error' : '' }}"
                                    @elseif ($issues->has($name)) aria-describedby="reservasi-{{ $name }}-error" @endif
                                    @if ($issues->has($name)) aria-invalid="true" @endif>
                                @if ($name === 'participant_count')
                                    <p class="portal-report-help" id="reservasi-kapasitas">Kapasitas tercatat {{ $room->capacity ?? 'belum tersedia' }}.</p>
                                @endif
                            @endif
                            @if ($issues->has($name))
                                <p class="portal-auth-error" id="reservasi-{{ $name }}-error">{{ $issues->first($name) }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="portal-report-actions">
                    <button class="button" type="submit">Kirim pengajuan</button>
                    <p role="status" data-portal-report-loading></p>
                </div>
            </form>
            <aside class="reservation-card reservation-notice" aria-labelledby="panduan-reservasi">
                <h2 id="panduan-reservasi">Perlu persetujuan Admin</h2>
                <p>Setelah terkirim, pengajuan menunggu peninjauan Admin. Ketersediaan dapat berubah. Gunakan ruangan setelah statusnya Disetujui.</p>
                <a class="event-action" href="{{ route('portal.reservations.index') }}">Lihat riwayat reservasi <span aria-hidden="true">↗</span></a>
            </aside>
        </div>
    </section>
@endsection
