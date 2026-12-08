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
