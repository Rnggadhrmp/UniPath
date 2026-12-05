@extends('layouts.portal')

@section('title', 'Notifikasi · UniPath')

@section('content')
    <div class="shell events-page student-service report-page student-notifications">
        <header class="events-heading">
            <div>
                <p class="eyebrow">Pusat Notifikasi</p>
                <h1>Notifikasi Anda</h1>
                <p class="intro">Tinjau pembaruan layanan UniPath untuk akun Anda.</p>
            </div>
            @isset($notificationUnreadCount)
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
            <div class="notification-panel notification-message">
                <p role="alert">{{ $error }}</p>
                <a class="event-action" href="{{ route('portal.notifications.index') }}">Kembali ke daftar awal</a>
            </div>
        @else
            <div class="notification-layout">
                <aside class="notification-panel notification-summary" aria-labelledby="ringkasan-notifikasi">
                    <h2 id="ringkasan-notifikasi">Ringkasan</h2>
                    <p id="jumlah-belum-dibaca">{{ $notificationUnreadCount }} notifikasi belum dibaca</p>
                </aside>

                <section class="notification-panel notification-inbox" aria-label="Daftar notifikasi">
                    @if ($notifications->isEmpty())
                        <p class="notification-empty">{{ $onFirstPage ? 'Belum ada notifikasi.' : 'Tidak ada notifikasi di halaman ini.' }}</p>
                        @unless ($onFirstPage)
                            <a class="event-action" href="{{ route('portal.notifications.index') }}">Kembali ke daftar awal</a>
                        @endunless
                    @else
                        <ul class="event-list notification-list">
                            @foreach ($notifications as $notification)
                                @php
                                    $icon = match ($notification['category']) {
                                        'Laporan fasilitas' => 'facility',
                                        'Reservasi ruangan' => 'room',
                                        'Laporan barang', 'Klaim barang', 'Laporan barang temuan' => 'lost',
                                        default => 'general',
                                    };
                                @endphp
                                <li @class(['event-row', 'notification-unread' => $notification['unread']])>
                                    <span class="notification-icon notification-icon-{{ $icon }}" aria-hidden="true"></span>
                                    <div class="notification-copy">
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
                                            <p class="notification-unavailable">Rincian tidak tersedia</p>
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
                    @endif
                </section>
            </div>
        @endisset
    </div>
@endsection
