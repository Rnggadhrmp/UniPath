@extends('layouts.portal')

@section('title', 'Klaim Lost & Found saya · UniPath')

@section('content')
    @include('portal.lost-found.history', ['history' => $claims, 'isClaim' => true])
@endsection
