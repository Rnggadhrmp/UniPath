@if($rules && $rules['mode']!=='info')
<div class="ew ew-inline">
@if($rules['mode']==='external')
<h2>Pendaftaran eksternal</h2><p>Pendaftaran dan konfirmasi dikelola {{ parse_url($rules['external_url'], PHP_URL_HOST) }}. UniPath tidak mencatat keikutsertaan.</p>
<a class="ew-btn" href="{{ $rules['external_url'] }}" target="_blank" rel="noopener noreferrer">Buka pendaftaran resmi ↗</a>
@elseif($rules['mode']==='internal')
<h2>{{ $rules['quota']-$rules['remaining'] }} dari {{ $rules['quota'] }} peserta</h2>
<progress max="{{ $rules['quota'] }}" value="{{ $rules['quota']-$rules['remaining'] }}" aria-label="Jumlah peserta"></progress>
<p>{{ $rules['remaining'] }} tempat tersisa · Gratis untuk mahasiswa aktif.</p>
<p>{{ \Carbon\Carbon::parse($rules['opens_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} – {{ \Carbon\Carbon::parse($rules['closes_at'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
<p>{{ $rules['allow_cancel']?'Pembatalan dan daftar ulang hingga pendaftaran ditutup, selama kuota tersedia.':'Pembatalan mandiri tidak diizinkan.' }}</p>
@if(isset($personal))
<a class="ew-btn" href="{{ route('agenda.registration',$personal->public_id) }}">Terdaftar · Lihat pendaftaran</a>
@elseif($rules['state']==='open')
@if(isset($settings))
<form method="post" action="{{ route('agenda.register',$event->public_id) }}">@csrf
<input type="hidden" name="request_id" value="{{ Str::uuid() }}"><input type="hidden" name="confirm" value="1">
<button class="ew-btn">Konfirmasi pendaftaran</button></form>
@else
<a class="ew-btn" href="{{ route('agenda.confirm',$event->public_id) }}">Daftar dengan UniPath</a>
@endif
@else
<strong>{{ ['early'=>'Pendaftaran belum dibuka','full'=>'Kuota penuh','closed'=>'Pendaftaran ditutup','cancelled'=>'Kegiatan dibatalkan'][$rules['state']] }}</strong>
@endif
@endif
</div>
@endif
