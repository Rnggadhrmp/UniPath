@extends('layouts.admin-auth')
@section('title', 'Jadwal Ruangan')
@section('content')
@include('admin.partials.shell-start')
<x-admin.page-heading title="Jadwal Ruangan" description="Kelola jadwal mingguan ruang kelas dalam waktu Indonesia barat." />
<div class="flex flex-wrap gap-2 mb-4">
    <a class="admin-action" href="{{ route('admin.schedules.create') }}">Tambah jadwal</a>
    <a class="admin-action" href="{{ route('admin.schedules.preview') }}">Cari kelas kosong</a>
</div>
<form class="admin-panel admin-content-panel flex flex-wrap items-end gap-3" method="get">
    @foreach(['building_id' => ['Gedung', $rooms->pluck('floor.building.name', 'floor.building.id')], 'room_id' => ['Ruangan', $rooms->mapWithKeys(fn ($r) => [$r->id => $r->name.' · '.$r->code])], 'day_of_week' => ['Hari', \App\Services\ClassroomFinder::DAYS]] as $key => [$label, $choices])
        <label class="admin-field">{{ $label }}<select name="{{ $key }}"><option value="">Semua</option>
            @foreach($choices as $id => $name)<option value="{{ $id }}" @selected(request($key) == $id)>{{ $name }}</option>@endforeach
        </select></label>
    @endforeach
    <label class="admin-field">Berlangsung pukul (WIB)<input type="time" name="time" value="{{ request('time') }}"></label>
    <button class="admin-action">Terapkan</button><a href="{{ route('admin.schedules.index') }}">Hapus filter</a>
</form>
<section class="admin-panel admin-content-panel mt-4">
    @forelse($schedules as $entry)
        <article class="border-b py-3">
            <h2 class="font-semibold">{{ $entry->subject?->name }} · {{ $entry->room->name }}</h2>
            <p>{{ $entry->room->floor->building->name }} · {{ \App\Services\ClassroomFinder::DAYS[$entry->day_of_week] }} {{ substr($entry->start_time,0,5) }}–{{ substr($entry->end_time,0,5) }} WIB · {{ $entry->academicPeriod->name }} · {{ $entry->is_active ? 'Aktif' : 'Nonaktif' }}</p>
            <a class="admin-action" href="{{ route('admin.schedules.edit', $entry) }}">Edit jadwal</a>
            <details><summary>Hapus jadwal</summary>
                <form method="post" action="{{ route('admin.schedules.destroy', $entry) }}">
                    @csrf @method('DELETE')
                    <label><input type="checkbox" name="confirm" value="1" required> Saya mengonfirmasi penghapusan jadwal ini.</label>
                    <button class="admin-action">Hapus jadwal ini</button>
                </form>
            </details>
        </article>
    @empty
        <p>Belum ada jadwal yang sesuai. Periksa filter atau tambahkan jadwal dari jadwal kuliah resmi.</p>
    @endforelse
    {{ $schedules->links() }}
</section>
@include('admin.partials.shell-end')
@endsection
