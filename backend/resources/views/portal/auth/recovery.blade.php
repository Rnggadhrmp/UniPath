@extends('layouts.portal')
@section('title', 'Lupa kata sandi · UniPath')
@section('content')
    <x-portal.campus-motion />
    <section class="login-page recovery-page" aria-labelledby="recovery-title">
        <aside class="login-identity" aria-label="Cara memulihkan akun">
            <div class="login-copy">
                <strong>UNIPATH / FT UNP</strong>
                <p class="login-tagline">Lupa kata sandi?</p>
                @if($ready)
                    <p>Temui petugas kampus yang berwenang dan tunjukkan bukti identitas. Minta kode sekali pakai, lalu buat kata sandi baru sendiri. Jangan bagikan kata sandi kepada siapa pun.</p>
                @else
                    <p>Jaga kerahasiaan kata sandi akun mahasiswa Anda.</p>
                @endif
            </div>
            <img class="login-campus-illustration" src="{{ Vite::asset('resources/images/explorer-v4/campus.svg') }}" width="560" height="420" alt="">
        </aside>
        <div class="login-panel">
            <header class="login-heading">
                <h1 id="recovery-title">Pulihkan akun</h1>
                @if($ready)
                    <p>Kode berlaku {{ max(1, (int) config('unipath.recovery_minutes')) }} menit sejak diterbitkan. Gunakan kode terbaru.</p>
                @else
                    <p>Pemulihan melalui petugas belum aktif. Jika masih dapat masuk, ubah kata sandi dari Profil saya.</p>
                @endif
            </header>
            @if($ready)
                <form class="login-form" action="{{ route('portal.recovery.reset') }}" method="post" data-recovery>
                    @csrf
                    @if($errors->any())
                        <div class="portal-form-error" role="alert" tabindex="-1" data-portal-form-error>
                            @foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach
                        </div>
                    @endif
                    @foreach(['login_id'=>'Nomor Induk Mahasiswa (NIM)', 'recovery_code'=>'Kode pemulihan', 'password'=>'Kata sandi baru', 'password_confirmation'=>'Ulangi kata sandi baru'] as $field=>$label)
                        @php($secret = str_starts_with($field, 'password'))
                        <div @class(['recovery-pair'=>$secret])>
                            <label for="recover-{{ $field }}">{{ $label }}</label>
                            <div class="login-field">
                                <input id="recover-{{ $field }}" required name="{{ $field }}" type="{{ $secret ? 'password' : 'text' }}"
                                    autocomplete="{{ $secret ? 'new-password' : ($field === 'login_id' ? 'username' : 'one-time-code') }}"
                                    maxlength="{{ $secret ? 72 : ($field === 'login_id' ? 40 : 32) }}"
                                    @if($secret) minlength="12" aria-describedby="password-help" @endif
                                    @error($field) aria-invalid="true" @enderror>
                                @if($secret)
                                    <button type="button" class="login-password-toggle" hidden aria-controls="recover-{{ $field }}">Tampilkan {{ strtolower($label) }}</button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                    <p id="password-help">Minimal 12 karakter, maksimal 72 byte. Setelah berhasil, masuk kembali di web dan Android.</p>
                    <div class="login-actions"><button type="submit">Simpan kata sandi</button></div>
                </form>
            @endif
            <x-portal.back-link :href="route('portal.login')">Kembali ke halaman masuk</x-portal.back-link>
        </div>
    </section>
@endsection
