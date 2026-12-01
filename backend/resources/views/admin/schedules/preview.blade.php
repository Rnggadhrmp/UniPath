@extends('layouts.admin-auth')
@section('title', 'Cari kelas kosong')
@section('content')
@include('admin.partials.shell-start')
<x-admin.page-heading title="Cari kelas kosong" description="Periksa bentrok jadwal pada tanggal dan waktu yang dipilih." />
<form class="admin-panel admin-content-panel flex flex-wrap items-end gap-3" method="get">
    <label class="admin-field">Tanggal<input type="date" name="date" value="{{ request('date') }}" required></label>
    @foreach(['start_time' => 'Mulai', 'end_time' => 'Selesai'] as $key => $label)
        <label class="admin-field">{{ $label }} (WIB)<input type="time" name="{{ $key }}" value="{{ request($key) }}" required></label>
    @endforeach
    <button class="admin-action">Cari ruangan</button>
</form>
@if($result)
    <section class="admin-panel admin-content-panel mt-4">
        <h2 class="font-semibold">Hasil pencarian</h2><p>{{ $result['message'] }}</p>
        <p>{{ $result['coverage']['with_schedule'] }} dari {{ $result['coverage']['eligible'] }} ruang memiliki data jadwal periode ini. Kelengkapan jadwal belum diverifikasi.</p>
        <ul>@foreach($result['data'] as $room)<li class="border-b py-2">{{ $room['name'] }} · {{ $room['building'] }} · {{ $room['floor'] }} — {{ $room['status'] }}</li>@endforeach</ul>
    </section>
@endif
@include('admin.partials.shell-end')
@endsection
