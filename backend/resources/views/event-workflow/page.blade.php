@extends($admin ? 'layouts.admin-auth' : 'layouts.portal')
@section('title', $heading.' · UniPath')
@section('content')
@if($admin)
@include('admin.partials.shell-start')
@else
<x-portal.campus-motion />
@endif
@php
$prefix=$admin?'admin.agenda.':'agenda.';
$time=fn($t)=>$t?->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i').' WIB';
@endphp
<div class="ew {{ $admin?'ev-root ew-admin':'agenda-edition' }}">
@if($admin)
<header class="dash-hero"><div class="dash-hero-copy"><p class="dash-eyebrow">Layanan kampus · Kegiatan Kampus</p><h1>{{ $heading }}</h1><p>Periksa mandat organisasi, jadwal dan metode pendaftaran.</p></div>
<a class="admin-action" href="{{ route('admin.events.index') }}">Kegiatan Kampus</a></header>
@else
<x-portal.back-link :href="$screen==='review'?route('agenda.submissions'):route('portal.events.index')">{{ $screen==='review'?'Riwayat pengajuan':'Agenda kampus' }}</x-portal.back-link>
<header class="ew-hero"><div><p class="ew-kicker">Agenda kampus</p><h1>{{ $heading }}</h1></div>
<div class="ew-art" aria-hidden="true"></div></header>
@if($screen!=='form')
<nav class="ew-links"  aria-label="Agenda mahasiswa">
@foreach(['form'=>'Ajukan Agenda','submissions'=>'Riwayat pengajuan','registrations'=>'Event Saya','manage'=>'Kelola Event Saya'] as $key=>$text)
<a @if(request()->routeIs('agenda.'.$key)) aria-current="page" @endif href="{{ route('agenda.'.$key) }}">{{ $text }}</a>
@endforeach
</nav>
@endif
@endif
@if(! $admin && session('status'))<p role="status" class="up-feedback" data-tone="success">{{ session('status') }}</p>@endif
@if(! $admin && $errors->any())<div role="alert" class="up-feedback" data-tone="error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@include('event-workflow.'.$screen)
</div>
@if($admin) @include('admin.partials.shell-end') @endif
@endsection
