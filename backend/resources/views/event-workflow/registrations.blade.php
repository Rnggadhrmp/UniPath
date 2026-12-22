<section class="ew-panel"><p>Hanya pendaftaran melalui UniPath.</p>
@forelse($rows as $p)
<a class="ew-row" href="{{ route('agenda.registration',$p->public_id) }}"><span><strong>{{ $p->event->title }}</strong><small>{{ $time($p->event->starts_at) }} · {{ $p->event->location }}</small></span><span>{{ $p::LABEL[$p->status] }}</span><span>Detail ›</span></a>
@empty<p>Belum ada pendaftaran. Jelajahi agenda untuk menemukan kegiatan.</p>@endforelse
{{ $rows->links() }}</section>
