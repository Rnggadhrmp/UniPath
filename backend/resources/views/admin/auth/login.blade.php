@extends('layouts.admin-auth')

@section('title', 'Masuk Admin')
@section('body_class', 'admin-login-body')

@section('content')
@php($hasError = $errors->any())
<main
    class="admin-login-page"
    style="--login-illust-light: url('{{ asset('branding/admin-login-illustration-light.jpg') }}'); --login-illust-dark: url('{{ asset('branding/admin-login-illustration-dark.jpg') }}');"
>
    <div class="admin-login-card">
        <section class="admin-login-left" aria-labelledby="login-heading">
            <header class="admin-login-topbar">
                <a href="{{ url('/') }}" class="admin-login-brand">
                    <span class="admin-login-brand-badge" aria-hidden="true">
                        <img src="{{ asset('branding/unipath-symbol-dark.png') }}" alt="" width="22" height="22">
                    </span>
                    <span class="admin-login-brand-text">
                        <span class="admin-login-brand-title">UniPath Admin</span>
                        <span class="admin-login-brand-sub">Fakultas Teknik · UNP</span>
                    </span>
                </a>

                <button
                    type="button"
                    hidden
                    class="admin-theme-pill"
                    data-admin-theme-toggle
                    aria-label="Ubah tema tampilan"
                >
                    <span class="admin-theme-segment admin-theme-segment--sun" aria-hidden="true">
                        @include('admin.partials.icon', ['name' => 'sun'])
                    </span>
                    <span class="admin-theme-segment admin-theme-segment--moon" aria-hidden="true">
                        @include('admin.partials.icon', ['name' => 'moon'])
                    </span>
                    <span class="admin-theme-label sr-only"></span>
                </button>
            </header>

            <div class="admin-login-stage">
                <div class="admin-login-heading">
                    <p class="admin-login-eyebrow">
                        <span class="admin-login-eyebrow-dot" aria-hidden="true"></span>
                        <span>Ruang administrasi</span>
                    </p>
                    <h1 id="login-heading">Selamat datang</h1>
                    <p>Masuk dengan akun administrator UniPath.</p>
                </div>

                <form method="POST" action="{{ route('admin.login.store') }}" class="admin-login-form">
                    @csrf

                    @if ($hasError)
                        <div class="admin-login-error-banner" role="alert" aria-live="polite">
                            <span class="admin-login-error-dot" aria-hidden="true"></span>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <div class="admin-login-field">
                        <label for="login_id">Login ID</label>
                        <div class="admin-login-input-wrap">
                            <input
                                id="login_id"
                                name="login_id"
                                type="text"
                                value="{{ old('login_id') }}"
                                required
                                maxlength="40"
                                autocomplete="username"
                                autofocus
                                @if ($hasError) aria-invalid="true" aria-describedby="login-error-guidance" @endif
                                class="admin-login-input"
                            >
                        </div>
                        @if ($hasError)
                            <p id="login-error-guidance" class="admin-login-field-error">
                                Periksa kembali Login ID dan kata sandi Anda.
                            </p>
                        @endif
                    </div>

                    <div class="admin-login-field">
                        <label for="password">Kata sandi</label>
                        <div class="admin-login-input-wrap">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                class="admin-login-input admin-login-input-password"
                            >
                            <button
                                type="button"
                                class="admin-login-password-toggle"
                                data-password-toggle="password"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                hidden
                            >Tampilkan</button>
                        </div>
                    </div>

                    <button type="submit" class="admin-login-submit">
                        Masuk ke Admin
                    </button>
                </form>
            </div>

            <footer class="admin-login-footer">
                <div class="admin-login-footer-row">
                    <p class="admin-login-access-note">Akses hanya untuk akun admin aktif.</p>
                    <a href="{{ url('/') }}" class="admin-login-home-link">← Beranda UniPath</a>
                </div>
                <p class="admin-login-context-note">
                    Data lokasi hanya ditampilkan setelah gedung dan pemetaannya diverifikasi.
                </p>
            </footer>
        </section>

        <aside class="admin-login-right" aria-label="Identitas Portal Administrasi UniPath">
            <div class="admin-login-right-overlay">
                <p class="admin-login-right-eyebrow">
                    <span class="admin-login-right-dot" aria-hidden="true"></span>
                    <span>Portal Administrasi · FT UNP</span>
                </p>
                <h2 class="admin-login-right-title">Kendali penuh<br>navigasi kampus</h2>
                <p class="admin-login-right-sub">
                    Kelola gedung, denah 2D, ruangan, dan layanan kampus FT UNP dari satu ruang kerja terpadu.
                </p>
                <div class="admin-login-chips" aria-hidden="true">
                    <span class="admin-login-chip">
                        <span class="admin-login-chip-dot admin-login-chip-dot--mint"></span>
                        <span>Gedung &amp; Denah 2D</span>
                    </span>
                    <span class="admin-login-chip">
                        <span class="admin-login-chip-dot admin-login-chip-dot--amber"></span>
                        <span>Checkpoint QR &amp; Layanan</span>
                    </span>
                </div>
            </div>
        </aside>
    </div>
</main>
@endsection
