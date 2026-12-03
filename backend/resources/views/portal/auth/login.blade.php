@extends('layouts.portal')

@section('title', 'Masuk sebagai mahasiswa · UniPath')

@section('content')
    <section class="shell events-page portal-auth-page" aria-labelledby="judul-masuk">
        <header class="events-heading">
            <p class="eyebrow">Portal mahasiswa FT UNP</p>
            <h1 id="judul-masuk">Masuk sebagai mahasiswa</h1>
            <p class="intro">{{ $accountRequested ? 'Masuk untuk membuka halaman akun Anda.' : 'Gunakan NIM dan kata sandi akun UniPath Anda.' }}</p>
        </header>

        <form class="portal-auth-form" method="post" action="{{ route('portal.login.store') }}">
            @csrf
            @if ($errors->has('credentials'))
                <p class="portal-auth-error" role="alert">{{ $errors->first('credentials') }}</p>
            @endif

            <div>
                <label for="mahasiswa-nim">Nomor Induk Mahasiswa (NIM)</label>
                <input id="mahasiswa-nim" name="login_id" type="text" autocomplete="username" maxlength="40"
                    value="{{ old('login_id') }}" required
                    @if ($errors->has('login_id')) aria-invalid="true" aria-describedby="nim-error" @endif>
                @error('login_id')
                    <p class="portal-auth-error" id="nim-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="mahasiswa-password">Kata sandi</label>
                <input id="mahasiswa-password" name="password" type="password" autocomplete="current-password" maxlength="72"
                    required @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                @error('password')
                    <p class="portal-auth-error" id="password-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button class="button" type="submit">Masuk</button>
        </form>
    </section>
@endsection
