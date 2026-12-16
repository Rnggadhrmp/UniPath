@extends('layouts.portal')

@section('title', 'Laporan Lost & Found saya · UniPath')

@section('content')
    @include('portal.lost-found.history', ['history' => $items, 'isClaim' => false])
@endsection
