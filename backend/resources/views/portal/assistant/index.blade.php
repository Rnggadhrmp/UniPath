@extends('layouts.portal')

@section('title', 'Asisten Kampus · UniPath')

@section('content')
@php($isWelcome = $question === null && $turns === [])
<section class="assistant-edition">
    <div class="assistant-atmosphere" aria-hidden="true">
        <i class="assistant-art-path"></i><i class="assistant-art-plan"></i>
        <i class="assistant-art-cloud"></i><i class="assistant-art-cloud-bottom"></i>
    </div>

    <div class="shell assistant-workspace">
        <nav class="assistant-toolbar" aria-label="Alat percakapan">
            <form method="post" action="{{ route('portal.assistant.reset') }}">
                @csrf
                <button class="assistant-new" type="submit"><span aria-hidden="true">＋</span> Percakapan baru</button>
            </form>
        </nav>

        <div class="assistant-content">
            @if ($isWelcome)
                <header class="assistant-intro">
                    <div class="assistant-welcome-art">
                        <span class="assistant-art-logo" role="img" aria-label="UniPath Assistant"></span>
                        <div class="assistant-atlas" aria-hidden="true">
                            @foreach (['halo', 'contours', 'plates', 'routes', 'buildings', 'atrium'] as $art)
                                <span class="assistant-art-{{ $art }}"></span>
                            @endforeach
                        </div>
                    </div>
                    <h1>Halo, siap jelajahi kampus?</h1>
                    <p>Temukan lokasi, kandidat ruang, dan agenda FT UNP dalam satu percakapan.</p>
                </header>

                <ul class="assistant-suggestions" aria-label="Mulai dari sini">
                    <li>
                        <a href="{{ route($canSearchRooms ? 'portal.classrooms.index' : 'portal.login') }}">
                            <i class="assistant-art-room" aria-hidden="true"></i>
                            <span><strong>Cari ruang belajar</strong><small>Cek jadwal untuk diskusi kelompok</small></span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('portal.locations.index') }}">
                            <i class="assistant-art-location" aria-hidden="true"></i>
                            <span><strong>Temukan lokasi</strong><small>Lihat direktori gedung dan ruang</small></span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('portal.events.index') }}">
                            <i class="assistant-art-event" aria-hidden="true"></i>
                            <span><strong>Lihat agenda</strong><small>Jelajahi kegiatan kampus</small></span>
                        </a>
                    </li>
                </ul>
            @else
                <h1 class="assistant-chat-title">Asisten Kampus</h1>
                <div class="assistant-transcript" aria-label="Percakapan">
                    @foreach ($turns as $turn)
                        <p class="assistant-question"><strong>Anda</strong><br>{{ $turn['question'] }}</p>
                        <article class="assistant-reply">
                            <p class="assistant-reply-name"><span class="assistant-symbol" aria-hidden="true"></span> UniPath Assistant</p>
                            <p>{{ $turn['summary'] }}</p>
                        </article>
                    @endforeach
                    @if ($question !== null)
                        <p class="assistant-question"><strong>Anda</strong><br>{{ $question }}</p>
                        <article class="assistant-reply" data-assistant-reply tabindex="-1">
                            <p class="assistant-reply-name"><span class="assistant-symbol" aria-hidden="true"></span> UniPath Assistant</p>
                            @if ($intentMessage)
                                <p role="status">{{ $intentMessage }}</p>
                            @elseif ($searchErrors)
                                <ul role="status">
                                    @foreach ($searchErrors as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @include('portal.assistant.results')
                        </article>
                    @endif
                </div>
            @endif

            @if ($question === null && $intentMessage)
                <p class="assistant-errors" role="status">{{ $intentMessage }}</p>
            @endif

            @if ($showRecovery)
                <div class="assistant-recovery">
                    @if (! $aiAvailable && ! $intentMessage)
                        <p>Pemrosesan eksternal belum aktif. Kamu tetap bisa bertanya untuk pencarian lokal.</p>
                    @endif
                    <nav aria-label="Pilihan pencarian tanpa AI">
                        <ul>
                            <li><a href="{{ route('portal.locations.index') }}">Cari lokasi</a></li>
                            <li><a href="{{ route('portal.events.index') }}">Lihat agenda</a></li>
                            <li>
                                @if ($canSearchRooms)
                                    <a href="{{ route('portal.classrooms.index') }}">Cari ruang</a>
                                @else
                                    <a href="{{ route('portal.login') }}">Masuk mahasiswa untuk cari ruang</a>
                                @endif
                            </li>
                        </ul>
                    </nav>
                </div>
            @endif

            <div class="assistant-composer">
                @unless ($pending)
                    <ul class="assistant-examples" data-assistant-examples hidden aria-label="Contoh pertanyaan">
                        @foreach (['Lokasi laboratorium' => 'Di mana Laboratorium Komputer?', 'Ruang untuk diskusi' => 'Carikan ruang untuk lima orang besok jam satu siang selama dua jam.', 'Agenda minggu ini' => 'Ada kegiatan kampus minggu ini?'] as $label => $example)
                            <li><button type="button" data-assistant-example="{{ $example }}">{{ $label }}</button></li>
                        @endforeach
                    </ul>
                    <form method="post" action="{{ route('portal.assistant.ask') }}" data-assistant-form data-assistant-intent>
                        @csrf
                        <label for="assistant-question">Pertanyaan tentang kampus</label>
                        <div class="assistant-input-row">
                            <textarea id="assistant-question" name="question" minlength="3" maxlength="500" rows="1" required
                                placeholder="Tanya tentang kampusmu…">{{ $retainQuestion ? $question : '' }}</textarea>
                            <button class="assistant-send" type="submit" aria-label="Kirim pertanyaan">
                                <span aria-hidden="true">↑</span>
                            </button>
                        </div>
                        <p class="assistant-loading" data-assistant-status role="status" hidden>Sedang membaca maksud pertanyaan…</p>
                    </form>
                @else
                    <form class="assistant-external-consent" method="post" action="{{ route('portal.assistant.confirm') }}"
                        aria-labelledby="assistant-external-title" aria-describedby="assistant-privacy">
                        @csrf
                        <input type="hidden" name="pending" value="{{ $pending['token'] }}">
                        <h2 id="assistant-external-title" data-assistant-reply tabindex="-1">Kirim pertanyaan ini ke {{ $providerName }}?</h2>
                        <p class="assistant-pending-question">{{ $pending['question'] }}</p>
                        <div class="assistant-privacy">
                            <p id="assistant-privacy">
                                Pencarian lokal belum mengenali pertanyaan ini. Dengan persetujuanmu, pertanyaan di atas akan dikirim ke {{ $providerName }} untuk mengenali maksud pencarian. Jangan masukkan nama lengkap, nomor identitas, atau informasi rahasia.
                                @if ($providerName === 'Google Gemini')
                                    Pada layanan gratis, Google dapat memakai masukan untuk meningkatkan produknya dan masukan dapat ditinjau oleh manusia.
                                @endif
                            </p>
                            <label class="assistant-consent">
                                <input type="checkbox" name="consent" value="1" autocomplete="off" required>
                                <span>Saya setuju pertanyaan ini diproses oleh {{ $providerName }}.</span>
                            </label>
                        </div>
                        <div class="assistant-consent-actions">
                            <button class="button" type="submit">Setujui dan kirim</button>
                            <button class="event-action" type="submit" name="cancel" value="1" formnovalidate>Batalkan pengiriman</button>
                        </div>
                    </form>
                @endunless
            </div>
        </div>
    </div>
</section>
@endsection
