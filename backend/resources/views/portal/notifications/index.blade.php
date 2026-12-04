@extends('layouts.portal')

@section('title', 'Notifikasi · UniPath')

@section('content')
    <div class="shell events-page student-service report-page student-notifications">
        <header class="events-heading">
            <h1>Notifikasi</h1>
            @isset($notificationUnreadCount)
                <p class="intro" id="jumlah-belum-dibaca">{{ $notificationUnreadCount }} notifikasi belum dibaca</p>
                @if ($notificationUnreadCount > 0 && ! isset($error))
                    <form class="notification-read-all" method="post" action="{{ route('portal.notifications.read-all') }}">
                        @csrf
                        @if ($returnCursor)
                            <input type="hidden" name="cursor" value="{{ $returnCursor }}">
                        @endif
                        <button class="button" type="submit" aria-describedby="jumlah-belum-dibaca">Tandai semua dibaca</button>
                    </form>
                @endif
            @endisset
        </header>

        @if (! isset($error) && session('notificationReadFeedback'))
            <p class="agenda-message student-message student-success" role="status">{{ session('notificationReadFeedback') }}</p>
        @endif

        @isset($error)
            <p class="agenda-message student-message" role="alert">{{ $error }}</p>
            <a class="event-action" href="{{ route('portal.notifications.index') }}">Kembali ke daftar awal</a>
        @elseif ($notifications->isEmpty())
            <p class="agenda-message student-message">{{ $onFirstPage ? 'Belum ada notifikasi.' : 'Tidak ada notifikasi di halaman ini.' }}</p>
            @unless ($onFirstPage)
                <a class="event-action" href="{{ route('portal.notifications.index') }}">Kembali ke daftar awal</a>
            @endunless
        @else
            <ul class="event-list event-results report-list">
                @foreach ($notifications as $notification)
                    <li @class(['event-row', 'notification-unread' => $notification['unread']])>
                        <div>
                            @if ($notification['category'])
                                <p class="event-category">{{ $notification['category'] }}</p>
                            @endif
                            <h2>{{ $notification['title'] }}</h2>
                            <p>{{ $notification['message'] }}</p>
                            <p class="student-notification-time">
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
                        <div class="notification-read-state">
                            <span @class(['event-status', 'notification-seen' => ! $notification['unread']])>{{ $notification['unread'] ? 'Belum dibaca' : 'Sudah dibaca' }}</span>
                            @if ($notification['readAction'])
                                <form method="post" action="{{ $notification['readAction'] }}">
                                    @csrf
                                    @if ($returnCursor)
                                        <input type="hidden" name="cursor" value="{{ $returnCursor }}">
                                    @endif
                                    <button class="notification-read-button" type="submit" aria-label="Tandai dibaca: {{ $notification['title'] }}">Tandai dibaca</button>
                                </form>
                            @endif
                        </div>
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
