@extends('layouts.admin-auth')
@section('title', 'Jadwal Ruangan')
@section('content')
@include('admin.partials.shell-start')
<x-admin.page-heading :title="$schedule->exists ? 'Edit jadwal' : 'Tambah jadwal'" description="Jadwal berulang setiap minggu dalam periode akademik yang dipilih. Semua waktu menggunakan WIB." />
<form class="admin-panel admin-content-panel grid gap-4 sm:grid-cols-2" method="post" action="{{ $schedule->exists ? route('admin.schedules.update', $schedule) : route('admin.schedules.store') }}">
    @csrf
    @if($schedule->exists) @method('PUT') @endif
    @foreach($options as $key => [$label, $choices])
        @php($optional = in_array($key, ['class_id', 'lecturer_profile_id']))
        <label class="admin-field">{{ $label }} {{ $optional ? '(opsional)' : '' }}
            <select name="{{ $key }}" @required(!$optional)>
                <option value="">Pilih {{ strtolower($label) }}</option>
                @foreach($choices as $id => $text)
                    <option value="{{ $id }}" @selected(old($key, $schedule->$key) == $id)>{{ $text }}</option>
                @endforeach
            </select>
        </label>
    @endforeach
    @foreach(['start_time' => 'Mulai', 'end_time' => 'Selesai'] as $key => $label)
        <label class="admin-field">{{ $label }} (WIB)
            <input type="time" name="{{ $key }}" value="{{ old($key, substr($schedule->$key ?? '', 0, 5)) }}" required>
        </label>
    @endforeach
    <div><button class="admin-action">Simpan jadwal</button> <a class="admin-action" href="{{ route('admin.schedules.index') }}">Batal</a></div>
</form>
@include('admin.partials.shell-end')
@endsection
