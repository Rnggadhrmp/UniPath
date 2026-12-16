@extends('layouts.admin-auth')
@section('title', 'Pemulihan mahasiswa')
@section('content')
@include('admin.partials.shell-start')
<div class="cm-root">
    <header class="dash-hero">
        <div class="dash-hero-copy">
            <p class="dash-eyebrow">Utama · Akun mahasiswa</p>
            <h1>Pemulihan mahasiswa</h1>
            <p>Kelola kode sekali pakai untuk membantu mahasiswa mengatur ulang kata sandi.</p>
        </div>
    </header>

    @isset($code)
        <section class="dash-card min-w-0" aria-labelledby="issued-heading">
            <div class="dash-card-header">
                <div class="min-w-0">
                    <h2 id="issued-heading">Kode pemulihan diterbitkan</h2>
                    <p class="dash-card-sub [overflow-wrap:anywhere]">{{ $student->name }} · {{ $student->login_id }}</p>
                </div>
            </div>
            <div class="cm-info-banner">
                <output class="block break-all font-mono text-xl font-bold" id="issued-code">{{ $code }}</output>
                <p>Berlaku sampai {{ $expires->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB.</p>
            </div>
            <p>Serahkan kode ini langsung kepada mahasiswa yang sudah diverifikasi. Kode hanya ditampilkan sekali.</p>
            <div class="ev-actions-bar">
                <a class="admin-action admin-action-primary" href="{{ route('admin.recovery') }}">Selesai</a>
            </div>
            <script>window.addEventListener('pagehide', () => document.getElementById('issued-code').textContent = 'Kode disembunyikan.')</script>
        </section>
    @elseif (!$ready)
        <p class="admin-notice" role="status">Pemulihan akun belum diaktifkan pada sistem ini.</p>
    @else
        <div class="ev-split-grid min-w-0">
            <form method="POST" action="{{ route('admin.recovery.manage') }}" class="dash-card min-w-0">
                @csrf
                <input type="hidden" name="nonce" value="{{ $nonce }}">
                <fieldset class="ev-form-section">
                    <legend class="ev-form-legend">Verifikasi identitas</legend>
                    <div class="ev-form-field min-w-0">
                        <label for="student_id">Mahasiswa aktif</label>
                        <select class="admin-field" id="student_id" required name="student_id" @error('student_id') aria-invalid="true" @enderror>
                            <option value="">Pilih mahasiswa</option>
                            @foreach ($students as $person)
                                <option value="{{ $person->id }}">{{ $person->login_id }} · {{ $person->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="cm-check-label">
                        <input type="checkbox" name="verified" value="1" @error('verified') aria-invalid="true" @enderror>
                        Saya telah memeriksa identitas mahasiswa yang dipilih secara langsung.
                    </label>
                </fieldset>
                <div class="ev-actions-bar">
                    <button type="submit" class="admin-action admin-action-primary" name="action" value="issue">Terbitkan kode</button>
                    <button type="submit" class="admin-action" name="action" value="revoke">Cabut kode</button>
                </div>
            </form>

            <aside class="dash-card" aria-labelledby="recovery-guide">
                <div class="dash-card-header">
                    <h2 id="recovery-guide">Ketentuan kode</h2>
                </div>
                <div class="ev-guide-tiles">
                    <div class="ev-guide-tile">
                        <strong>Penerbitan</strong>
                        <p>Setelah identitas diperiksa, serahkan kode langsung kepada mahasiswa. Kode hanya ditampilkan sekali dan berlaku {{ max(1, (int) config('unipath.recovery_minutes')) }} menit.</p>
                    </div>
                    <div class="ev-guide-tile">
                        <strong>Penggantian dan pencabutan</strong>
                        <p>Kode baru menggantikan kode lama. Cabut kode untuk membatalkannya tanpa menerbitkan pengganti.</p>
                    </div>
                </div>
            </aside>
        </div>
    @endisset
</div>
@include('admin.partials.shell-end')
@endsection
