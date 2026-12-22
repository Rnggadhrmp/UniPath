<section class="ew-panel">
@if($admin)
<nav class="ew-links"><a href="{{ route('admin.agenda.submissions') }}">Menunggu Verifikasi ({{ $count }})</a><a href="{{ route('admin.agenda.submissions',['history'=>1]) }}">Riwayat moderasi</a></nav>
@endif
@forelse($rows as $s)
<a class="ew-row" href="{{ route($prefix.'submission',$s->public_id) }}"><span><strong>{{ $s->title }}</strong><small>{{ $s->organizer }} · {{ $time($s->starts_at) }}</small></span><span class="ew-{{ $s->status }}">{{ $s::LABEL[$s->status] }}</span><span>{{ $admin?'Tinjau':'Detail' }} ›</span></a>
@empty<p>Belum ada pengajuan di sini.</p>@endforelse
{{ $rows->links() }}</section>
