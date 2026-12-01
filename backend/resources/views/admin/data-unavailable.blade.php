@extends('layouts.admin-auth')

@section('title', 'Data tidak tersedia')

@section('content')
@include('admin.partials.shell-start')
<header class="admin-heading">
    <h1>{{ ucfirst($section) }}</h1>
</header>
<div role="alert" class="admin-message">
    <p class="font-semibold">Data {{ $section }} sementara tidak tersedia.</p>
    <div class="mt-3 flex flex-wrap gap-2">
        <a href="{{ request()->fullUrl() }}" class="admin-action">Coba lagi</a>
        <a href="{{ route('admin.dashboard') }}" class="admin-action">Kembali ke ringkasan</a>
    </div>
</div>
@include('admin.partials.shell-end')
@endsection
