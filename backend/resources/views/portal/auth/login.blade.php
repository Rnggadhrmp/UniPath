@extends('layouts.portal')

@section('title', 'Masuk sebagai mahasiswa · UniPath')

@section('content')
    <x-portal.campus-motion />
    <section class="login-page" aria-labelledby="judul-masuk">
        <aside class="login-identity" aria-label="Portal mahasiswa FT UNP">
            <svg class="login-tracks" aria-hidden="true" viewBox="0 0 850 820" preserveAspectRatio="none">
                <path fill="none" stroke="#c9bfff" stroke-width="2" d="M0 550H131Q174 550 174 507V419Q174 380 214 380H660Q698 380 698 341V155Q698 117 736 117H850M0 579H165Q203 579 203 541V459Q203 411 254 411H722Q760 411 760 373V305Q760 265 800 265H850M0 695H382Q430 695 430 741V820M490 0V55Q490 86 520 86H853"/>
            </svg>
            <div class="login-copy">
                <strong>UNIPATH / FT UNP</strong>
                <p class="login-tagline">Satu akun untuk<br>layanan kampus.</p>
                <p>Temukan ruang, kelola reservasi, dan laporkan fasilitas kampus dari satu tempat.</p>
            </div>
            <img class="login-campus-illustration" src="{{ Vite::asset('resources/images/explorer-v4/campus.svg') }}" width="560" height="420" alt="">
        </aside>
        <div class="login-panel">
            <form class="login-form" method="post" action="{{ route('portal.login.store') }}"
                aria-labelledby="judul-masuk" aria-describedby="petunjuk-masuk" data-portal-login>
                @csrf
                <header class="login-heading">
                    <h1 id="judul-masuk">Masuk sebagai mahasiswa</h1>
                    <p id="petunjuk-masuk">Gunakan NIM dan kata sandi UniPath.</p>
                    @if ($accountRequested)
                        <p>Masuk untuk membuka halaman akun Anda.</p>
                    @endif
                </header>
                @if (session('recovered'))
                    <p class="up-feedback" data-tone="success" role="status">Kata sandi diperbarui. Silakan masuk dengan kata sandi baru.</p>
                @endif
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
                    <div class="login-field">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M2 5h20v14H2ZM10 10a2 2 0 1 1-4 0 2 2 0 1 1 4 0M5 16q3-5 6 0m3-6h5m-5 4h4"/></svg>
                        <input id="mahasiswa-nim" name="login_id" type="text" autocomplete="username" maxlength="40" placeholder="Masukkan NIM"
                            value="{{ old('login_id') }}" required
                            @if ($errors->has('login_id')) aria-invalid="true" aria-describedby="nim-error" @endif>
                    </div>
                    @error('login_id')
                        <p class="portal-auth-error" id="nim-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="login-password-label">
                        <label for="mahasiswa-password">Kata sandi</label>
                        <a href="{{ route('portal.recovery') }}">Lupa kata sandi?</a>
                    </div>
                    <div class="login-field">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 10h14v11H5ZM8 10V7a4 4 0 1 1 8 0v3M12 14v3"/></svg>
                        <input id="mahasiswa-password" name="password" type="password" autocomplete="current-password" maxlength="72" placeholder="Masukkan kata sandi"
                            required @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                        <button class="login-password-toggle" type="button" aria-controls="mahasiswa-password" data-login-password-toggle hidden>Tampilkan kata sandi</button>
                    </div>
                    @error('password')
                        <p class="portal-auth-error" id="password-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="login-actions">
                    <button type="submit">Masuk
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                    </button>
                    <p role="status" data-login-status></p>
                </div>
            </form>
            @if (\App\Services\ExhibitionDemo::generation())
                <form method="post" action="{{ route('portal.login.demo') }}" class="login-actions demo-entry">
                    @csrf
                    <button type="submit">Coba Akun Demo
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M8 5l11 7-11 7z"/></svg>
                    </button>
                </form>
            @endif
            <x-portal.back-link :href="route('portal.home')">Kembali ke beranda</x-portal.back-link>
        </div>
    </section>
@endsection
