<div class="ew-grid"><section class="ew-panel">
<p class="ew-{{ $s->status }}">{{ $s::LABEL[$s->status] }}</p><h2>{{ $s->title }}</h2>
<p>{{ $s->category }} · {{ $s->organizer }}</p>
<p>{{ $time($s->starts_at) }} – {{ $time($s->ends_at) }}</p>
<p>{{ $s->location }}</p><p>{{ $s->description }}</p>
@if($s->information_url)<a href="{{ $s->information_url }}" target="_blank" rel="noopener noreferrer">Periksa informasi resmi ↗</a>@endif
<h2>Pendaftaran peserta</h2><p>{{ $s::MODES[$s->mode] }}</p>
@if($s->mode==='internal')
<p>{{ $s->quota }} mahasiswa aktif · {{ $time($s->opens_at) }} – {{ $time($s->closes_at) }}</p><p>{{ $s->allow_cancel?'Pembatalan dan daftar ulang sampai batas pendaftaran.':'Pembatalan tidak diizinkan.' }}</p>
@elseif($s->external_url)<a href="{{ $s->external_url }}" target="_blank" rel="noopener noreferrer">{{ $s->external_url }} ↗</a>@endif
<h2>Kontak privat</h2>
@if($admin)<p>Pengaju · {{ $s->student?->name }} ({{ $s->student?->login_id }})</p>@endif
<p>{{ $s->contact_name }} · {{ $s->contact_value }}</p>
@if($s->reviewed_at)<p>{{ $time($s->reviewed_at) }} @if($admin) · {{ $s->reviewer?->name }} @endif</p>@endif
@if($s->rejection_reason)<p class="ew-danger">Alasan penolakan · {{ $s->rejection_reason }}</p>@endif
@if($s->event?->status==='published')<a href="{{ route('portal.events.show',$s->event->public_id) }}">Lihat agenda</a>@endif
@if($s->event && ($admin || ($s->mode==='internal' && $s->controls(auth('student')->user()))))
<a class="ew-btn" href="{{ route($prefix.'participants',$s->event->public_id) }}">{{ $admin?'Kelola kegiatan':'Daftar peserta' }}</a>
@endif
</section>
<section class="ew-panel"><a target="_blank" rel="noopener" href="{{ route($prefix.'poster',$s->public_id) }}"><img src="{{ route($prefix.'poster',$s->public_id) }}" alt="Poster {{ $s->title }}">Lihat poster ukuran penuh ↗</a>
@if($admin && $s->status==='pending')
<form method="post" action="{{ route('admin.agenda.approve',$s->public_id) }}">@csrf
<h2>Pemeriksaan Admin</h2>
<label><input type="checkbox" name="verified" required> Mandat organisasi dan kewenangan pengaju sudah saya verifikasi.</label>
<label><input type="checkbox" name="rules_checked" required> Poster, privasi, tautan dan metode pendaftaran sesuai. Registrasi internal gratis.</label>
<details><summary>Tinjau persetujuan</summary><p>Informasi publik dan poster akan diterbitkan. Kontak privat tetap dirahasiakan.</p><button class="ew-btn">Setujui dan terbitkan</button></details></form>
<details><summary class="ew-danger">Tolak pengajuan</summary>
<form method="post" action="{{ route('admin.agenda.reject',$s->public_id) }}">@csrf<label>Alasan untuk pengaju<textarea name="reason" maxlength="1000" required></textarea></label><button class="ew-btn ew-stop">Kirim penolakan</button></form></details>
@endif</section></div>
