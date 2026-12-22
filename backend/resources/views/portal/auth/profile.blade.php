@extends('layouts.portal')
@section('title', 'Profil saya · UniPath')
@section('content')
<x-portal.campus-motion />
@php
    $main = route('portal.profile.show');
    $titles = ['kontak'=>'Informasi kontak','foto'=>'Foto profil','sandi'=>'Keamanan akun','tampilan'=>'Preferensi tampilan'];
    $help = [
        'kontak'=>'Kelola nomor telepon. NIM tetap digunakan untuk masuk.',
        'foto'=>'Gunakan foto yang jelas agar akunmu mudah dikenali.',
        'sandi'=>'Lindungi akunmu dengan kata sandi unik yang tidak dipakai di layanan lain.',
        'tampilan'=>'Sesuaikan warna dan gerak latar UniPath di perangkat ini.',
    ];
    $icons = ['kontak'=>'M3 5h18v14H3ZM3 6l9 7 9-7','sandi'=>'M5 10h14v11H5ZM8 10V7a4 4 0 1 1 8 0v3M12 14v3','tampilan'=>'M17 12a5 5 0 1 1-10 0 5 5 0 1 1 10 0M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1 1m12 12 1 1M5 19l1-1M18 6l1-1'];
@endphp
<div class="dash-v4 pm">
    <x-portal.back-link :href="$section === 'profil' ? route('portal.account') : $main">{{ $section === 'profil' ? 'Kembali ke beranda' : 'Kembali ke profil' }}</x-portal.back-link>
    @if(session('profile_status'))
        <p class="up-feedback" data-tone="success" role="status">{{ session('profile_status') }}</p>
    @endif
    @if($section === 'profil')
        <h1>Profil saya</h1>
        <section class="dv-profile">
            <div class="dv-identity">
                <x-portal.student-avatar :name="$student->name"/>
                <p class="dv-label">Mahasiswa / FT UNP<strong>NIM {{ $student->login_id }}</strong></p>
                <h2>{{ $student->name ?: 'Mahasiswa' }}</h2>
                <a class="pm-btn" href="{{ $main }}?bagian=foto">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 7h4l2-3h6l2 3h4v13H3ZM16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0"/></svg>Kelola foto
                </a>
            </div>
            <div class="dv-info">
                <h2>Identitas mahasiswa</h2>
                <dl>
                    <div><dt>Program studi</dt><dd>{{ $student->studentProfile?->studyProgram?->name ?: 'Belum tercatat' }}</dd></div>
                    <div><dt>Kelas</dt><dd>{{ $student->studentProfile?->campusClass?->name ?: 'Belum tercatat' }}</dd></div>
                </dl>
                <p>Data akademik hanya dapat dibaca.</p>
            </div>
        </section>
        @foreach(['kontak'=>'Ubah kontak','sandi'=>'Ubah kata sandi','tampilan'=>'Atur tampilan'] as $key=>$label)
            <section class="pm-row">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $icons[$key] }}"/></svg>
                <h2>{{ $titles[$key] }}</h2>
                <div>
                    @if($key === 'kontak')
                        {{ $student->email ?: 'Email belum tercatat' }}<p>{{ $student->phone ?: 'Telepon belum tercatat' }}</p>
                    @elseif($key === 'sandi')
                        Kata sandi<p aria-hidden="true">••••••••••••</p>
                    @else
                        <span data-theme-summary>Tema peramban</span><p data-motion-summary>Gerak jalur kampus</p>
                    @endif
                </div>
                <a class="pm-btn" href="{{ $main }}?bagian={{ $key }}">{{ $label }}</a>
            </section>
        @endforeach
        <form method="POST" action="{{ route('portal.logout') }}">@csrf
            <button class="pm-btn danger"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M10 4H4v16h6m-1-8h12m-5-5 5 5-5 5"/></svg>Keluar</button>
        </form>
    @else
        <div class="pm-editor">
            <header>
                <span class="dv-label">Profil mahasiswa</span>
                <h1>{{ $titles[$section] }}</h1>
                <p>{{ $help[$section] }}</p>
            </header>
            <section class="pm-panel">
                <h2>{{ ['foto'=>'Kelola foto','kontak'=>'Ubah kontak','sandi'=>'Ubah kata sandi','tampilan'=>'Tema dan gerak'][$section] }}</h2>
                @if($errors->any())
                    <div class="up-feedback" data-tone="error" role="alert">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
                @if($section === 'tampilan')
                    <form data-preferences>
                        <div class="pm-themes">
                            @foreach(['light'=>'Terang','dark'=>'Gelap'] as $mode=>$label)
                                <label><span class="pm-sample {{ $mode }}"></span>{{ $label }}
                                    <input type="radio" name="theme" value="{{ $mode }}">
                                </label>
                            @endforeach
                        </div>
                        <label><input type="checkbox" name="motion"> Gerak jalur kampus</label>
                        <p data-motion-note>Pilihan disimpan di peramban ini.</p>
                        <p class="up-feedback" data-tone="success" role="status"></p>
                        <div class="pm-actions"><a href="{{ $main }}" class="pm-btn">Batal</a><button class="pm-btn primary">Simpan tampilan</button></div>
                    </form>
                @elseif($section === 'foto')
                    <form method="POST" action="{{ route('portal.profile.upload') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="pm-preview"><x-portal.student-avatar :name="$student->name"/><img hidden alt="Pratinjau foto baru"></div>
                        <label>Foto baru<input type="file" name="photo" required accept="image/jpeg,image/png"></label>
                        <p>JPG atau PNG, maksimal 2 MB dan 4096 × 4096 piksel.</p>
                        <div class="pm-actions">
                            @if($student->avatar_path)<button type="button" data-remove-photo class="pm-btn danger">Hapus foto saat ini</button>@endif
                            <a class="pm-btn" href="{{ $main }}">Batal</a><button class="pm-btn primary">Simpan foto</button>
                        </div>
                    </form>
                    @if($student->avatar_path)
                        <dialog aria-labelledby="remove-title">
                            <h2 id="remove-title">Hapus foto profil?</h2>
                            <p>Foto akan diganti dengan inisial atau ikon akun. Tindakan ini tidak dapat dibatalkan.</p>
                            <form method="POST" action="{{ route('portal.profile.remove') }}" class="pm-actions">
                                @csrf @method('DELETE')
                                <button type="button" autofocus class="pm-btn" data-cancel>Batal</button>
                                <button class="pm-btn danger" name="confirm" value="1">Hapus foto</button>
                            </form>
                        </dialog>
                    @endif
                @else
                    <form method="POST" action="{{ route($section === 'kontak' ? 'portal.profile.contact' : 'portal.profile.password') }}">
                        @csrf
                        @if($section === 'kontak')
                            @method('PATCH')
                            <label>Email pribadi<input readonly value="{{ $student->email }}" placeholder="Belum tercatat"></label>
                            <p>Perubahan email belum tersedia karena memerlukan verifikasi.</p>
                            <label>Nomor telepon<input name="phone" type="tel" autocomplete="tel" maxlength="16" value="{{ is_string(old('phone',$student->phone)) ? old('phone',$student->phone) : '' }}"></label>
                            <p>Masukkan 7–15 angka dengan awalan + bila diperlukan. Kosongkan untuk menghapus nomor.</p>
                        @else
                            @method('PUT')
                            @foreach(['current_password'=>'Kata sandi saat ini','password'=>'Kata sandi baru','password_confirmation'=>'Ulangi kata sandi baru'] as $field=>$label)
                                <label for="{{ $field }}">{{ $label }}</label>
                                <div class="pm-secret">
                                    <input required type="password" id="{{ $field }}" name="{{ $field }}" maxlength="72" autocomplete="{{ $loop->first ? 'current-password' : 'new-password' }}">
                                    <button type="button" aria-controls="{{ $field }}" aria-pressed="false">Tampilkan</button>
                                </div>
                            @endforeach
                            @if(isset($student->student_session_version))
                                <p>Gunakan minimal 12 karakter dan maksimal 72 byte. Setelah disimpan, masuk kembali di perangkat lain dan Android.</p>
                            @else
                                <p class="up-feedback" data-tone="warning" role="alert">Perubahan kata sandi belum tersedia pada sistem ini.</p>
                            @endif
                        @endif
                        <div class="pm-actions"><a class="pm-btn" href="{{ $main }}">Batal</a><button class="pm-btn primary" @disabled($section === 'sandi' && !isset($student->student_session_version))>Simpan {{ $section === 'kontak' ? 'kontak' : 'kata sandi' }}</button></div>
                    </form>
                @endif
            </section>
        </div>
    @endif
</div>
@endsection
