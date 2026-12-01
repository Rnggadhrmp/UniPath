@extends('layouts.admin-auth')
@section('title','Reservasi Ruangan')
@section('content')
@include('admin.partials.shell-start')
<x-admin.page-heading title="Reservasi Ruangan" description="Tinjau pengajuan berdasarkan ruang dan waktu penggunaan." />
<form method="get" class="admin-panel admin-content-panel flex flex-wrap items-end gap-3">
    <label>Status <select class="admin-field" name="status"><option value="">Semua</option>
        @foreach(\App\Services\ReservationWorkflow::LABELS as $key=>$label)
            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
        @endforeach
    </select></label>
    @foreach(['room'=>'Nama atau kode ruang','building'=>'Nama atau kode gedung','date'=>'Tanggal (WIB)'] as $field=>$label)
        <label>{{ $label }} <input class="admin-field" type="{{ $field === 'date' ? 'date' : 'text' }}" name="{{ $field }}" value="{{ request($field) }}"></label>
    @endforeach
    <button class="admin-action" type="submit">Terapkan filter</button>
    <a class="admin-link" href="{{ route('admin.reservations.index') }}">Hapus filter</a>
</form>
<section class="admin-panel admin-content-panel mt-4">
    @forelse($rows as $row)
        <article class="border-b py-3">
            <a class="admin-link" href="{{ route('admin.reservations.show',$row) }}">Pengajuan #{{ $row->id }} · {{ $row->room?->name ?? 'Ruang tidak tersedia' }}</a>
            <p>{{ $row->user?->name }} · {{ \App\Services\ReservationWorkflow::PURPOSES[$row->purpose] ?? $row->purpose }} · {{ \App\Services\ReservationWorkflow::LABELS[$row->status] ?? $row->status }}</p>
            <p>{{ $row->starts_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}–{{ $row->ends_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</p>
        </article>
    @empty
        <p>{{ request()->hasAny(['status','room','building','date']) ? 'Tidak ada reservasi yang sesuai dengan filter.' : 'Belum ada pengajuan reservasi.' }}</p>
    @endforelse
    {{ $rows->links('admin.partials.pagination',['resourceLabel'=>'reservasi']) }}
</section>
@include('admin.partials.shell-end')
@endsection
