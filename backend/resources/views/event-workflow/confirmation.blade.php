<div class="ew-grid"><section class="ew-panel"><h2>{{ $event->title }}</h2><p>{{ $time($event->starts_at) }} · {{ $event->location }}</p>
<h2>Akun mahasiswa</h2><p>{{ auth('student')->user()->name }} · NIM •••• {{ substr(auth('student')->user()->login_id,-4) }}</p>
<p>Pengelola dapat melihat nama akun Anda setelah pendaftaran.</p></section>
<section class="ew-panel">@include('event-workflow.availability',['rules'=>$settings->summary()])</section></div>
