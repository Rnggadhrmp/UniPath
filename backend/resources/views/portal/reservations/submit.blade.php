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
    <section class="shell events-page student-service student-form-page" aria-labelledby="judul-reservasi">
        <a class="event-action student-back" href="{{ route('portal.classrooms.index') }}">
            <span aria-hidden="true">←</span> Kembali ke pencarian ruang
        </a>
        <header class="events-heading">
            <p class="eyebrow">Reservasi ruangan</p>
            <h1 id="judul-reservasi">Ajukan reservasi</h1>
            <p class="intro">{{ $room->name }} · {{ $room->floor->building->name }}</p>
        </header>

        <form class="portal-auth-form portal-report-form" method="post" action="{{ route('portal.reservations.store', $room->id) }}"
            data-portal-report-form data-submission-message="Pengajuan reservasi sedang dikirim.">
            @csrf
            <input type="hidden" name="_submission" value="{{ $token }}">
            @if ($issues->any())
                @include('portal.form-errors', [
                    'heading' => 'Periksa pengajuan reservasi',
                    'prefix' => 'reservasi-',
                    'generalErrors' => [...$issues->get('form'), ...$issues->get('reservation')],
                    'error' => null,
                ])
            @endif
            <p class="portal-report-guidance">Isi semua kolom. Setelah terkirim, pengajuan menunggu peninjauan Admin. Gunakan ruangan setelah statusnya Disetujui.</p>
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
    </section>
@endsection
