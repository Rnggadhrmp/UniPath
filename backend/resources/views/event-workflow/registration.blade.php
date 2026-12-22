<div class="ew-grid"><section class="ew-panel"><h2>{{ $p->event->title }}</h2><p>{{ $time($p->event->starts_at) }} · {{ $p->event->location }}</p><p>Kode pendaftaran · {{ $p->public_id }}</p>
<h2>Riwayat pendaftaran</h2>
@foreach($history as $row)<p>{{ $p::LABEL[$row->action] }} · {{ $time(\Carbon\Carbon::parse($row->created_at,'UTC')) }}</p>@endforeach
</section><section class="ew-panel"><h2>{{ $info['label'] }}</h2>
@if($info['reason'])<p>{{ $info['reason'] }}</p>@endif
@if($info['can_cancel'])
<form action="{{ route('agenda.cancel',$p->public_id) }}" method="post">@csrf
<input type="hidden" name="request_id" value="{{ Str::uuid() }}">
<label><input name="confirm" type="checkbox" required> Saya ingin melepaskan tempat ini. Pendaftaran ulang bergantung pada kuota dan batas waktu.</label><button class="ew-btn ew-stop">Batalkan pendaftaran</button></form>
@endif
@if($p->event->status==='published')<a class="ew-btn" href="{{ route($info['can_register']?'agenda.confirm':'portal.events.show',$p->event->public_id) }}">{{ $info['can_register']?'Daftar kembali':'Lihat agenda' }}</a>@endif
</section></div>
