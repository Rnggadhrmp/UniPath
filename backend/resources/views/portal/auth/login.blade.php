@extends('layouts.portal')

@section('title', 'Masuk sebagai mahasiswa · UniPath')

@section('content')
    <section class="shell login-page" aria-labelledby="judul-masuk">
        <a class="event-action login-back" href="{{ route('portal.home') }}"><span aria-hidden="true">←</span> Kembali ke beranda</a>
        <div class="login-layout">
            <header class="events-heading login-heading">
                <p class="eyebrow">Portal mahasiswa FT UNP</p>
                <h1 id="judul-masuk">Masuk sebagai mahasiswa</h1>
                <p class="intro">{{ $accountRequested ? 'Masuk untuk membuka halaman akun Anda.' : 'Akses pencarian ruang, laporan fasilitas, dan layanan mahasiswa UniPath.' }}</p>
            </header>

            <form class="portal-auth-form login-form" method="post" action="{{ route('portal.login.store') }}"
                aria-labelledby="judul-formulir-masuk" aria-describedby="petunjuk-masuk" data-portal-login>
                @csrf
                <div>
                    <h2 id="judul-formulir-masuk">Akun UniPath</h2>
                    <p id="petunjuk-masuk">Gunakan NIM dan kata sandi akun UniPath Anda.</p>
                </div>
                @if ($errors->any())
                    <div class="portal-form-error" role="alert" tabindex="-1" aria-labelledby="masuk-kendala" data-portal-form-error>
                        @if ($errors->has('credentials'))
                            <p id="masuk-kendala"><strong>Masuk belum berhasil</strong></p>
                            <p>{{ $errors->first('credentials') }}</p>
                        @else
                            <p id="masuk-kendala"><strong>Periksa isian masuk</strong></p>
                            <ul>
                                @error('login_id')
                                    <li><a href="#mahasiswa-nim">{{ $message }}</a></li>
                                @enderror
                                @error('password')
                                    <li><a href="#mahasiswa-password">{{ $message }}</a></li>
                                @enderror
                            </ul>
                        @endif
                    </div>
                @endif

                <div>
                    <label for="mahasiswa-nim">Nomor Induk Mahasiswa (NIM)</label>
                    <input id="mahasiswa-nim" name="login_id" type="text" autocomplete="username" maxlength="40"
                        value="{{ old('login_id') }}" required
                        @if ($errors->has('login_id')) aria-invalid="true" aria-describedby="nim-error" @endif>
                    @error('login_id')
                        <p class="portal-auth-error" id="nim-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="mahasiswa-password">Kata sandi</label>
                    <div class="login-password">
                        <input id="mahasiswa-password" name="password" type="password" autocomplete="current-password" maxlength="72"
                            required @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                        <button class="login-password-toggle" type="button" aria-controls="mahasiswa-password" data-login-password-toggle hidden>Tampilkan kata sandi</button>
                    </div>
                    @error('password')
                        <p class="portal-auth-error" id="password-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="login-actions">
                    <button class="button" type="submit">Masuk</button>
                    <p role="status" data-login-status></p>
                </div>
            </form>
        </div>
    </section>
@endsection
