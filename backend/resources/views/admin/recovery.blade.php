@extends('layouts.admin-auth')
@section('title', 'Pemulihan mahasiswa')
@section('content')
@include('admin.partials.shell-start')
<div class="dash-root">
    <section class="dash-card mx-auto max-w-2xl space-y-5 p-6">
        <h1 class="text-2xl font-bold">Pemulihan mahasiswa</h1>
        @isset($code)
            <p>{{ $student->name }} · {{ $student->login_id }}</p>
            <p>Serahkan kode ini langsung kepada mahasiswa yang sudah diverifikasi. Kode hanya ditampilkan sekali.</p>
            <output class="block break-all font-mono text-xl font-bold" id="issued-code">{{ $code }}</output>
            <p>Berlaku sampai {{ $expires->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB.</p>
            <a class="admin-action" href="{{ route('admin.recovery') }}">Selesai</a>
            <script>window.addEventListener('pagehide', () => document.getElementById('issued-code').textContent = 'Kode disembunyikan.')</script>
        @else
            @if(!$ready)
                <p>Pemulihan akun belum diaktifkan pada sistem ini.</p>
            @else
                <p>Periksa identitas mahasiswa secara langsung sebelum menerbitkan kode. Kode baru menggantikan kode lama dan berlaku {{ max(1, (int) config('unipath.recovery_minutes')) }} menit.</p>
                <form method="POST" action="{{ route('admin.recovery.manage') }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="nonce" value="{{ $nonce }}">
                    <label class="block" for="student_id">Mahasiswa aktif</label>
                    <select class="w-full rounded-lg border p-3" id="student_id" required name="student_id">
                        <option value="">Pilih mahasiswa</option>
                        @foreach($students as $person)
                            <option value="{{ $person->id }}">{{ $person->login_id }} · {{ $person->name }}</option>
                        @endforeach
                    </select>
                    <label class="flex items-center gap-2"><input type="checkbox" name="verified" value="1"> Saya telah memeriksa identitas mahasiswa yang dipilih.</label>
                    <div class="flex flex-wrap gap-3">
                        <button class="admin-action admin-action-primary" name="action" value="issue">Terbitkan kode</button>
                        <button class="admin-action" name="action" value="revoke">Cabut kode</button>
                    </div>
                </form>
            @endif
        @endisset
    </section>
</div>
@include('admin.partials.shell-end')
@endsection
