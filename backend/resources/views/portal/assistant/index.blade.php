@extends('layouts.portal')

@section('title', 'Asisten Kampus · UniPath')

@section('content')
<section class="assistant-edition">
    <header class="assistant-intro">
        <div class="shell">
            <p class="assistant-mode">Pencarian terstruktur</p>
            <h1>Asisten Kampus</h1>
            <p>Temukan lokasi, kandidat ruang, dan agenda Fakultas Teknik UNP dari data UniPath.</p>
        </div>
    </header>

    <div class="shell assistant-workspace">
        <nav class="assistant-options" aria-label="Pilihan pencarian">
            @foreach ($tools as $key => $label)
                <a href="{{ route('portal.assistant.index', ['mode' => $key]) }}"
                    @if ($tool === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="assistant-content">
            <section class="assistant-panel" aria-labelledby="assistant-question-title">
                <h2 id="assistant-question-title">Tanya Asisten</h2>
                @if ($question !== null)
                    <p class="assistant-question"><strong>Pertanyaan Anda</strong><br>{{ $question }}</p>
                @endif
                @if ($intentMessage)
                    <p class="assistant-errors" role="alert">{{ $intentMessage }}</p>
                @endif
                @if ($aiAvailable)
                    <form method="post" action="{{ route('portal.assistant.ask') }}" data-assistant-form data-assistant-intent>
                        @csrf
                        <label for="assistant-question">Pertanyaan tentang kampus</label>
                        <textarea id="assistant-question" name="question" minlength="3" maxlength="500" rows="3" required
                            aria-describedby="assistant-privacy">{{ $question ?? '' }}</textarea>
                        <p id="assistant-privacy">Pertanyaan dikirim ke {{ $providerName }} untuk mengenali maksud pencarian. Jangan masukkan nama lengkap, nomor identitas, atau informasi rahasia.</p>
                        @if ($providerName === 'Google Gemini')
                            <p>Pada layanan gratis, Google dapat memakai masukan untuk meningkatkan produknya dan masukan dapat ditinjau oleh manusia.</p>
                        @endif
                        <label class="assistant-consent">
                            <input type="checkbox" name="consent" value="1" required>
                            <span>Saya setuju pertanyaan ini diproses oleh {{ $providerName }}.</span>
                        </label>
                        <button class="button" type="submit">{{ $intentMessage ? 'Kirim ulang pertanyaan' : 'Kirim pertanyaan' }}</button>
                        <p class="assistant-loading" data-assistant-status role="status" hidden>Sedang membaca maksud pertanyaan…</p>
                    </form>
                    <ul class="assistant-examples" data-assistant-examples hidden>
                        @foreach (['Di mana Laboratorium Komputer?', 'Carikan ruang untuk lima orang besok jam satu siang selama dua jam.', 'Ada kegiatan kampus minggu ini?'] as $example)
                            <li><button type="button" data-assistant-example>{{ $example }}</button></li>
                        @endforeach
                    </ul>
                @else
                    <p>Mode AI belum aktif. Gunakan pilihan pencarian terstruktur di halaman ini.</p>
                @endif
            </section>
            <section class="assistant-panel" aria-labelledby="assistant-form-title">
                <h2 id="assistant-form-title">{{ $tools[$tool] }}</h2>
                @if ($tool === 'ruang' && ! $canSearchRooms)
                    <p>Masuk dengan akun mahasiswa aktif untuk mencari kandidat ruang.</p>
                    <a class="button button-primary" href="{{ route('portal.login') }}">Masuk mahasiswa</a>
                @else
                    @if ($searchErrors)
                        <ul class="assistant-errors" role="alert">
                            @foreach ($searchErrors as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <form method="post" action="{{ route('portal.assistant.'.$tool) }}" data-assistant-form>
                        @csrf
                        @if ($tool === 'lokasi')
                            <label for="assistant-query">Nama atau kode lokasi</label>
                            <input id="assistant-query" name="q" value="{{ $values['q'] ?? '' }}"
                                maxlength="80" minlength="2" aria-describedby="assistant-example" required>
                            <p id="assistant-example">Misalnya, masukkan nama gedung atau kode ruang yang ingin dikunjungi.</p>
                        @elseif ($tool === 'agenda')
                            <label for="assistant-query">Judul kegiatan (opsional)</label>
                            <input id="assistant-query" name="q" value="{{ $values['q'] ?? '' }}" maxlength="80" minlength="2"
                                aria-describedby="assistant-example">
                            <p id="assistant-example">Misalnya, cari judul yang memuat kata seminar. Kosongkan untuk melihat agenda mendatang.</p>
                            <label for="assistant-date">Tanggal (opsional, WIB)</label>
                            <input id="assistant-date" type="date" name="date" value="{{ $values['date'] ?? '' }}" aria-describedby="assistant-agenda-date-hint">
                            <div class="assistant-fields">
                                <label>Dari tanggal (WIB)
                                    <input type="date" name="date_from" value="{{ $values['date_from'] ?? '' }}" aria-describedby="assistant-agenda-date-hint">
                                </label>
                                <label>Sampai tanggal (WIB)
                                    <input type="date" name="date_to" value="{{ $values['date_to'] ?? '' }}" aria-describedby="assistant-agenda-date-hint">
                                </label>
                            </div>
                            <p id="assistant-agenda-date-hint">Gunakan satu tanggal atau isi kedua tanggal untuk mencari dalam rentang.</p>
                        @else
                            <p id="assistant-example">Misalnya, cari ruang untuk 20 orang dengan waktu mulai 10.00 WIB dan durasi 60 menit.</p>
                            <div class="assistant-fields" aria-describedby="assistant-example">
                                <label>Tanggal (WIB)
                                    <input type="date" name="date" value="{{ $values['date'] ?? '' }}" required>
                                </label>
                                <label>Jumlah peserta
                                    <input type="number" name="min_capacity" min="1" max="65535" value="{{ $values['min_capacity'] ?? '' }}" required>
                                </label>
                                <label>Mulai (WIB)
                                    <input type="time" name="start_time" value="{{ $values['start_time'] ?? '' }}" required>
                                </label>
                                <label>Selesai (WIB)
                                    <input type="time" name="end_time" value="{{ $values['end_time'] ?? '' }}" aria-describedby="assistant-end-hint">
                                </label>
                                <label>Durasi (menit)
                                    <input type="number" name="duration" min="1" max="1439" value="{{ $values['duration'] ?? '' }}" aria-describedby="assistant-end-hint">
                                </label>
                            </div>
                            <p id="assistant-end-hint">Isi salah satu: jam selesai atau durasi. Pencarian berlaku untuk satu hari WIB.</p>
                        @endif
                        <button class="button button-primary" type="submit">{{ $tools[$tool] }}</button>
                        <p class="assistant-loading" data-assistant-status role="status" hidden>Sedang mencari data kampus…</p>
                    </form>
                @endif
            </section>

            @if ($result !== null)
                <section aria-labelledby="assistant-results-title">
                    <h2 id="assistant-results-title">Hasil pencarian</h2>
                    @if ($result['message'])
                        <p class="assistant-result-note">{{ $result['message'] }}</p>
                    @endif
                    @if (isset($result['coverage']))
                        <p class="assistant-result-note">
                            {{ $result['coverage']['with_schedule'] }} dari {{ $result['coverage']['eligible'] }}
                            ruang yang memenuhi filter memiliki data jadwal pada periode ini.
                            Kelengkapan jadwal belum terverifikasi. Hasil tidak menjamin ruang tersedia atau reservasi disetujui.
                            Kandidat diurutkan dari kapasitas tercatat terkecil yang memenuhi jumlah peserta.
                        </p>
                    @endif
                    @if ($result['items'])
                        <ul class="assistant-results">
                            @foreach ($result['items'] as $item)
                                <li class="assistant-panel">
                                    <p class="assistant-mode">{{ $item['label'] }}</p>
                                    <h3>{{ $item['title'] }}</h3>
                                    <p>{{ $item['detail'] }}</p>
                                    @isset($item['url'])
                                        <a href="{{ $item['url'] }}" aria-label="{{ $item['action'] }}: {{ $item['title'] }}">{{ $item['action'] }}</a>
                                    @endisset
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @isset($result['searchUrl'])
                        <a class="assistant-service-link" href="{{ $result['searchUrl'] }}">Lihat pencarian ruang dan opsi reservasi</a>
                    @endisset
                </section>
            @endif
        </div>
    </div>
</section>
@endsection
