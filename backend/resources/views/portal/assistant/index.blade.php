@extends('layouts.portal')

@section('title', 'Asisten Kampus · UniPath')

@section('content')
@php($isWelcome = ! $pending && $question === null && $turns === [])
<x-portal.campus-motion />
<section class="assistant-edition av4 {{ $isWelcome ? 'av-welcome' : 'av-chat' }}">
    <div class="av-shell">
        <nav class="assistant-toolbar" aria-label="Alat percakapan">
            @unless ($isWelcome)
                <h1>Asisten Kampus</h1>
            @endunless
            <details class="av-settings">
                <summary aria-label="Pengaturan asisten" title="Pengaturan asisten">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 7h4m5 0h9M3 17h9m5 0h4"/><circle cx="9.5" cy="7" r="2.5"/><circle cx="14.5" cy="17" r="2.5"/></svg>
                </summary>
                <form method="post" action="{{ route('portal.assistant.revoke') }}">
                    @csrf
                    <strong>Pengaturan asisten</strong>
                    <p>Cabut izin agar Gemini harus meminta persetujuan lagi.</p>
                    <button class="assistant-new" type="submit">Cabut izin Gemini</button>
                </form>
            </details>
            <form method="post" action="{{ route('portal.assistant.reset') }}">
                @csrf
                <button class="assistant-new" type="submit" aria-label="Percakapan baru">
                    <svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 10h14M10 3v14"/></svg>
                    Percakapan baru
                </button>
            </form>
        </nav>

        <div class="av-content">
            @if ($isWelcome)
                <header class="av-intro">
                    <div class="av-skyline" aria-hidden="true">
                        <svg viewBox="0 0 810 176" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M0 120H106Q133 120 133 93V72Q133 52 160 52H320L398 91H643Q666 91 666 63V45Q666 24 697 24H810"/>
                            <ellipse cx="405" cy="129" rx="166" ry="36"/><ellipse cx="405" cy="129" rx="136" ry="27"/>
                            <g fill="currentColor"><circle cx="133" cy="78" r="5"/><circle cx="666" cy="55" r="5"/><circle cx="275" cy="151" r="5"/></g>
                        </svg>
                        <span class="assistant-symbol"></span>
                    </div>
                    <p class="assistant-mode">Asisten Kampus &nbsp; / &nbsp; UniPath</p>
                    <h1>Mau cari apa di kampus?</h1>
                    <p>Temukan gedung, cek agenda, atau cari ruang belajar dengan akun mahasiswa.</p>
                </header>
            @else
                <div class="assistant-transcript" aria-label="Percakapan">
                    @foreach ($turns as $turn)
                        <p class="assistant-question"><strong class="av-sr">Anda</strong>{{ $turn['question'] }}</p>
                        <article class="assistant-reply">
                            <p class="assistant-reply-name"><span class="assistant-symbol" aria-hidden="true"></span> UniPath Assistant</p>
                            <p>{{ $turn['summary'] }}</p>
                        </article>
                    @endforeach
                    @if ($question !== null)
                        <p class="assistant-question"><strong class="av-sr">Anda</strong>{{ $question }}</p>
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
                <p class="up-feedback" data-tone="{{ $showRecovery ? 'warning' : 'info' }}" role="status">{{ $intentMessage }}</p>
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
                    <ul class="assistant-examples" data-assistant-examples hidden aria-label="Saran pertanyaan">
                        @foreach ([
                            ['map-pin', 'Lokasi laboratorium', 'Di mana Laboratorium Multimedia?'],
                            ['room', 'Ruang untuk diskusi', 'Carikan ruang untuk lima orang besok jam satu siang selama dua jam.'],
                            ['calendar', 'Agenda minggu ini', 'Ada kegiatan kampus minggu ini?'],
                        ] as [$icon, $label, $example])
                            <li>
                                <button type="button" data-assistant-example="{{ $example }}">
                                    @if ($icon === 'room')
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 21h18M5 21V4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v17M14 12h1"/>
                                        </svg>
                                    @else
                                        @include('portal.events.partials.icon', ['name' => $icon])
                                    @endif
                                    {{ $label }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    <form method="post" action="{{ route('portal.assistant.ask') }}" data-assistant-form data-assistant-intent>
                        @csrf
                        <label class="av-sr" for="assistant-question">Pertanyaan tentang kampus</label>
                        <div class="assistant-input-row">
                            <textarea id="assistant-question" name="question" minlength="3" maxlength="500" rows="1" required
                                placeholder="Tanya tentang kampusmu…">{{ $retainQuestion ? $question : '' }}</textarea>
                            <button class="assistant-send" type="submit" aria-label="Kirim pertanyaan">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21V3M4 11l8-8 8 8"/></svg>
                            </button>
                        </div>
                        <p class="assistant-loading" data-assistant-status role="status" hidden>Sedang membaca maksud pertanyaan…</p>
                    </form>
                    @unless ($isWelcome)
                        <small class="av-hint">Enter untuk mengirim &nbsp; / &nbsp; Shift + Enter untuk baris baru</small>
                    @endunless
                @else
                    <dialog open class="av-permission" aria-labelledby="assistant-external-title">
                    <form class="assistant-external-consent" method="post" action="{{ route('portal.assistant.confirm') }}"
                        aria-labelledby="assistant-external-title" aria-describedby="assistant-privacy">
                        @csrf
                        <input type="hidden" name="pending" value="{{ $pending['token'] }}">
                        <h2 id="assistant-external-title" data-assistant-reply tabindex="-1">Kirim pertanyaan ini ke {{ $providerName }}?</h2>
                        <p class="assistant-pending-question">{{ $pending['question'] }}</p>
                        <div class="assistant-privacy">
                            <p id="assistant-privacy">
                                UniPath belum memahami pertanyaan ini secara lokal. {{ $providerName }} dapat membantu mengenali maksudnya. Hindari data pribadi dan rahasia.
                                @if ($providerName === 'Google Gemini')
                                    <input type="hidden" name="remember" value="1">
                                    Izin berlaku {{ auth('student')->check() ? 'di Web dan Android untuk akun ini' : 'selama sesi tamu ini' }}. Cabut di Pengaturan asisten.
                                    Pada layanan gratis, Google dapat memakai masukan untuk meningkatkan produknya dan masukan dapat ditinjau oleh manusia.
                                @endif
                            </p>
                            <label class="assistant-consent">
                                <input type="checkbox" name="consent" value="1" autocomplete="off" required>
                                <span>Saya setuju {{ $providerName === 'Google Gemini' ? 'mengirim pertanyaan ini dan berikutnya ke Gemini hanya jika pencarian lokal tidak memahaminya' : 'pertanyaan ini diproses oleh '.$providerName }}.</span>
                            </label>
                        </div>
                        <div class="assistant-consent-actions">
                            <button class="button" type="submit">Setujui dan kirim</button>
                            <button class="event-action" type="submit" name="cancel" value="1" formnovalidate>Batalkan pengiriman</button>
                        </div>
                    </form>
                    </dialog>
                @endunless
            </div>
        </div>

        @if ($isWelcome && ! $pending)
            <nav class="av-services" aria-label="Akses langsung">
                <h2 class="assistant-mode">Akses langsung</h2>
                <ul>
                    <li>
                        <a href="{{ route('portal.locations.index') }}">
                            <span><strong>Temukan lokasi</strong>Direktori kampus</span>
                            @include('portal.events.partials.icon', ['name' => 'arrow-right'])
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('portal.events.index') }}">
                            <span><strong>Lihat agenda</strong>Kegiatan kampus</span>
                            @include('portal.events.partials.icon', ['name' => 'arrow-right'])
                        </a>
                    </li>
                    <li>
                        <a href="{{ route($canSearchRooms ? 'portal.classrooms.index' : 'portal.login') }}">
                            <span><strong>Cari ruang</strong>{{ $canSearchRooms ? 'Cek jadwal ruang' : 'Masuk mahasiswa' }}</span>
                            @include('portal.events.partials.icon', ['name' => 'arrow-right'])
                        </a>
                    </li>
                </ul>
            </nav>
        @endif
    </div>
</section>
@endsection
