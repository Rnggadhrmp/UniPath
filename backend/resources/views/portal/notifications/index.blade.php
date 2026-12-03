@extends('layouts.portal')

@section('title', 'Notifikasi · UniPath')

@section('content')
    <div class="shell events-page report-page">
        <header class="events-heading">
            <h1>Notifikasi</h1>
            @isset($notificationUnreadCount)
                <p class="intro">{{ $notificationUnreadCount }} notifikasi belum dibaca</p>
            @endisset
        </header>

        @isset($error)
            <p class="agenda-message">{{ $error }}</p>
            <a class="event-action" href="{{ route('portal.notifications.index') }}">Kembali ke daftar awal</a>
        @elseif ($notifications->isEmpty())
            <p class="agenda-message">{{ $onFirstPage ? 'Belum ada notifikasi.' : 'Tidak ada notifikasi di halaman ini.' }}</p>
            @unless ($onFirstPage)
                <a class="event-action" href="{{ route('portal.notifications.index') }}">Kembali ke daftar awal</a>
            @endunless
        @else
            <ul class="event-list event-results report-list">
                @foreach ($notifications as $notification)
                    <li class="event-row">
                        <div>
                            @if ($notification['category'])
                                <p class="event-category">{{ $notification['category'] }}</p>
                            @endif
                            <h2>{{ $notification['title'] }}</h2>
                            <p>{{ $notification['message'] }}</p>
                            <p>
                                @if ($notification['date'])
                                    <time datetime="{{ $notification['date']->toIso8601String() }}">{{ $notification['date']->translatedFormat('j F Y, H.i') }} WIB</time>
                                @else
                                    Waktu tidak tersedia
                                @endif
                            </p>
                            @if ($notification['url'])
                                <a class="event-action" href="{{ $notification['url'] }}" aria-label="Lihat rincian: {{ $notification['title'] }}">Lihat rincian</a>
                            @else
                                <p>Rincian tidak tersedia</p>
                            @endif
                        </div>
                        <span class="event-status">{{ $notification['unread'] ? 'Belum dibaca' : 'Sudah dibaca' }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($previousUrl || $nextUrl)
                <nav class="event-pagination" aria-label="Halaman notifikasi">
                    @if ($previousUrl)
                        <a class="event-action" href="{{ $previousUrl }}" rel="prev">Sebelumnya</a>
                    @endif
                    @if ($nextUrl)
                        <a class="event-action" href="{{ $nextUrl }}" rel="next">Berikutnya</a>
                    @endif
                </nav>
            @endif
        @endisset
    </div>
@endsection
