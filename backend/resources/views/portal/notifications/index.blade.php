@extends('layouts.portal')

@section('title', 'Notifikasi · UniPath')

@section('content')
    <x-portal.campus-motion />
    <div class="student-notifications">
        <header class="in-heading">
            <div>
                <p class="in-label">Aktivitas kampus</p>
                <h1>Notifikasi</h1>
                @if (! isset($error))
                    <div class="in-summary">
                        @if ($notificationUnreadCount > 0)
                            <p id="jumlah-belum-dibaca" class="in-new">{{ $notificationUnreadCount }} notifikasi belum dibaca</p>
                            <form class="notification-read-all" method="post" action="{{ route('portal.notifications.read-all') }}">
                                @csrf
                                @if ($returnCursor)
                                    <input type="hidden" name="cursor" value="{{ $returnCursor }}">
                                @endif
                                <button class="in-action in-primary" type="submit" aria-describedby="jumlah-belum-dibaca">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12l5 5L17 6m-6 9 3 3 8-10"/></svg>
                                    Tandai semua dibaca
                                </button>
                            </form>
                        @else
                            <span class="in-sr">0 notifikasi belum dibaca</span>
                            <p>{{ $notifications->isEmpty() ? 'Pembaruan layanan untuk akun Anda.' : 'Semua notifikasi sudah dibaca.' }}</p>
                        @endif
                    </div>
                @endif
            </div>
            @if (! isset($error) && $notifications->isNotEmpty())
                <span class="in-mail" aria-hidden="true"></span>
            @endif
        </header>

        @if (! isset($error) && session('notificationReadFeedback'))
            <p class="up-feedback" data-tone="success" role="status">{{ session('notificationReadFeedback') }}</p>
        @endif

        @isset($error)
            <div class="in-panel in-empty">
                <p class="up-feedback" data-tone="error" role="alert">{{ $error }}</p>
                <x-portal.back-link :href="route('portal.notifications.index')">Kembali ke daftar awal</x-portal.back-link>
            </div>
        @else
            <section class="in-panel" aria-label="Daftar notifikasi">
                @if ($notifications->isEmpty())
                    <div class="in-empty">
                        @if ($onFirstPage)
                            <span class="in-mail" aria-hidden="true"></span>
                            <h2>Belum ada notifikasi.</h2>
                            <p>Pembaruan reservasi, laporan fasilitas, dan barang hilang atau temuan akan muncul di sini.</p>
                        @else
                            <p>Tidak ada notifikasi di halaman ini.</p>
                            <x-portal.back-link :href="route('portal.notifications.index')">Kembali ke daftar awal</x-portal.back-link>
                        @endif
                    </div>
                @else
                    <ul class="in-list">
                        @foreach ($notifications as $notification)
                            @php
                                [$type, $path] = match ($notification['category']) {
                                    'Reservasi ruangan' => ['room', 'M3 5h18v16H3ZM3 10h18M7 3v4m10-4v4M8 15l3 3 5-5'],
                                    'Laporan fasilitas' => ['repair', 'M21 6l-5 5-3-3 5-5a6 6 0 0 0-8 7L3 17a3 3 0 0 0 4 4l7-7a6 6 0 0 0 7-8Z'],
                                    'Laporan barang temuan' => ['found', 'M3 7l9-4 9 4v10l-9 4-9-4ZM3 7l9 4 9-4m-9 4v10'],
                                    'Klaim barang' => ['claim', 'M12 2l9 4v6q0 6-9 10-9-4-9-10V6ZM8 12l3 3 5-6'],
                                    'Laporan barang' => ['item', 'M3 8h18v13H3ZM8 8V6a4 4 0 0 1 8 0v2M3 13h18m-9-2v4'],
                                    default => ['general', 'M3 18h18l-2-4v-4a7 7 0 0 0-14 0v4zM10 21h4'],
                                };
                            @endphp
                            <li @class(['in-row', 'in-unread' => $notification['unread']]) data-type="{{ $type }}">
                                <span class="in-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" fill="none"><path d="{{ $path }}"/></svg>
                                </span>
                                @if ($notification['category'])
                                    <p class="in-label">{{ $notification['category'] }}</p>
                                @endif
                                <div class="in-copy">
                                    <h2>{{ $notification['title'] }}</h2>
                                    <p>{{ $notification['message'] }}</p>
                                </div>
                                <p class="student-notification-time">
                                    @if ($notification['date'])
                                        <time datetime="{{ $notification['date']->toIso8601String() }}">{{ $notification['date']->translatedFormat('j F Y, H.i') }} WIB</time>
                                    @else
                                        Waktu tidak tersedia
                                    @endif
                                </p>
                                @if ($notification['url'])
                                    <a class="in-link" href="{{ $notification['url'] }}" aria-label="Lihat rincian: {{ $notification['title'] }}">Lihat rincian</a>
                                @else
                                    <p class="notification-unavailable">Rincian tidak tersedia</p>
                                @endif
                                <span class="in-state">
                                    @unless ($notification['unread'])
                                        @include('portal.notifications.check')
                                    @endunless
                                    {{ $notification['unread'] ? 'Belum dibaca' : 'Sudah dibaca' }}
                                </span>
                                @if ($notification['readAction'])
                                    <form method="post" action="{{ $notification['readAction'] }}">
                                        @csrf
                                        @if ($returnCursor)
                                            <input type="hidden" name="cursor" value="{{ $returnCursor }}">
                                        @endif
                                        <button class="in-action" type="submit" aria-label="Tandai dibaca: {{ $notification['title'] }}">
                                            @include('portal.notifications.check')
                                            Tandai dibaca
                                        </button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($previousUrl || $nextUrl)
                        <nav class="in-pages" aria-label="Halaman notifikasi">
                            @if ($previousUrl)
                                <a class="in-link" href="{{ $previousUrl }}" rel="prev">Sebelumnya</a>
                            @endif
                            @if ($nextUrl)
                                <a class="in-link" href="{{ $nextUrl }}" rel="next">Berikutnya</a>
                            @endif
                        </nav>
                    @endif
                @endif
            </section>
        @endif
    </div>
@endsection
