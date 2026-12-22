<section class="ew-panel"><h2>{{ $event->title }}</h2><p>{{ $time($event->starts_at) }} · {{ $event->location }}</p>
@if($settings->mode==='internal')
@php($rules=$settings->summary())
<p><strong>{{ $settings->quota-$rules['remaining'] }} terdaftar</strong> · {{ $rules['remaining'] }} dari {{ $settings->quota }} tempat tersisa · {{ $cancelled }} membatalkan</p>
<p>{{ $time($settings->opens_at) }} – {{ $time($settings->closes_at) }}</p>
<form class="ew-search" method="get"><label>Cari peserta<input name="q" type="search" maxlength="80" value="{{ request('q') }}" placeholder="Nama peserta"></label><button class="ew-btn">Cari</button></form>
<div class="ew-scroll"><table><thead><tr><th>Nama peserta</th><th>Tanggal daftar</th><th>Status</th></tr></thead>
<tbody>@forelse($rows as $p)<tr><td>{{ $p->student?->name }}</td><td>{{ $time($p->registered_at) }}</td><td>{{ $p::LABEL[$p->status] }}</td></tr>@empty<tr><td colspan="3">Tidak ada peserta yang sesuai.</td></tr>@endforelse</tbody></table></div>
{{ $rows->links() }}
<details><summary>Ekspor CSV</summary><form action="{{ route($prefix.'csv',$event->public_id) }}" method="post">@csrf
<label><input type="checkbox" name="confirm" required> Unduh semua peserta aktif (kode, nama dan status) hanya untuk kegiatan ini. Jangan bagikan ke publik.</label><button class="ew-btn">Unduh CSV</button></form></details>
@else<p>{{ $settings->mode==='external'?'Pendaftaran dikelola penyelenggara eksternal.':'Informasi saja.' }}</p>@endif
@if($settings->cancelled_at)<p>Kegiatan dibatalkan · {{ $settings->cancellation_reason }}</p>
@elseif($admin && $event->ends_at->isFuture())
@if($settings->mode==='internal' && $settings->closes_at->isFuture())
<details><summary>Ubah kuota</summary><form action="{{ route('admin.agenda.quota',$event->public_id) }}" method="post">@csrf<label>Kuota baru<input type="number" name="quota" min="1" required></label><label>Alasan perubahan<input name="reason" maxlength="1000" required></label><button class="ew-btn">Simpan kuota</button></form></details>
@endif
<details><summary class="ew-danger">Batalkan kegiatan</summary><form method="post" action="{{ route('admin.agenda.stop',$event->public_id) }}">@csrf<label>Alasan untuk peserta<textarea name="reason" maxlength="1000" required></textarea></label><label><input name="confirm" type="checkbox" required> Tarik kegiatan dan beri tahu semua peserta aktif. Tindakan ini tidak dapat diurungkan.</label><button class="ew-btn ew-stop">Batalkan kegiatan</button></form></details>
@endif
</section>
