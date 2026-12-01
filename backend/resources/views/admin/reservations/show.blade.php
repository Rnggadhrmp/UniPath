@extends('layouts.admin-auth')
@section('title','Detail reservasi')
@section('content')
@include('admin.partials.shell-start')
<a class="admin-link" href="{{ route('admin.reservations.index') }}">Kembali ke reservasi</a>
<x-admin.page-heading :title="'Pengajuan #'.$row->id" />
<section class="admin-panel admin-content-panel">
    <h2>{{ $row->room?->name ?? 'Ruang tidak tersedia' }} · {{ $row->room?->floor?->building?->name }}</h2>
    <p>{{ $row->user?->name }} · {{ \App\Services\ReservationWorkflow::PURPOSES[$row->purpose] ?? $row->purpose }} · {{ $row->participant_count }} peserta</p>
    <p>{{ $row->starts_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}–{{ $row->ends_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</p>
    <p>Status saat ini · {{ \App\Services\ReservationWorkflow::LABELS[$row->status] ?? $row->status }}</p>
    @foreach($history as $item)
        <p>{{ \Carbon\CarbonImmutable::parse($item->created_at,'UTC')->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB · {{ $item->name }} · {{ \App\Services\ReservationWorkflow::LABELS[$item->status] ?? $item->status }} {{ $item->reason }}</p>
    @endforeach
</section>
@if($errors->any())
    <ul role="alert" class="admin-notice">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
@foreach(array_diff(\App\Services\ReservationWorkflow::next($row->status), ['cancelled']) as $action)
    <form method="post" action="{{ route('admin.reservations.decide',$row) }}" class="admin-panel admin-content-panel grid gap-3 mt-4">
        @csrf @method('PATCH')
        <input type="hidden" name="status" value="{{ $action }}">
        @if($action === 'confirmed')
            <label><input required type="checkbox" name="coverage" value="1"> Saya telah memeriksa penggunaan ruang. Cakupan jadwal belum terverifikasi lengkap.</label>
        @elseif($action === 'rejected')
            <label>Alasan penolakan <textarea class="admin-field" required name="reason" maxlength="255">{{ old('reason') }}</textarea></label>
        @endif
        @php($verb = ['reviewing'=>'Mulai peninjauan','confirmed'=>'Setujui reservasi','rejected'=>'Tolak pengajuan'][$action])
        <label><input required type="checkbox" name="confirmation" value="1"> Saya mengonfirmasi tindakan “{{ $verb }}”.</label>
        <button class="admin-action" type="submit">{{ $verb }}</button>
    </form>
@endforeach
@include('admin.partials.shell-end')
@endsection
