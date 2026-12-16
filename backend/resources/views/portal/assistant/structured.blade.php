@extends('layouts.portal')

@section('title', 'Pencarian Kampus · UniPath')

@section('content')
<section class="assistant-edition">
    <div class="shell assistant-workspace">
        <x-portal.back-link :href="route('portal.assistant.index')">Kembali ke Asisten Kampus</x-portal.back-link>
        <h1 class="assistant-chat-title">Pencarian kampus</h1>
        <nav class="assistant-options" aria-label="Pilihan pencarian terstruktur">
            @foreach ($tools as $key => $label)
                <a href="{{ route('portal.assistant.index', ['mode' => $key]) }}"
                    @if ($tool === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @include('portal.assistant.search')
        @include('portal.assistant.results')
    </div>
</section>
@endsection
