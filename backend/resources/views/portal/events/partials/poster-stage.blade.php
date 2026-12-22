@php
    $allowedVariants = ['lead', 'detail', 'thumb'];
    $allowedTones = ['upcoming', 'live', 'past'];

    $safeVariant = isset($variant) && in_array($variant, $allowedVariants, true) ? $variant : 'detail';
    $safeTone = isset($tone) && in_array($tone, $allowedTones, true) ? $tone : 'upcoming';
    $showAction = (bool) ($showActionLink ?? false);
    $unavailableFlag = (bool) ($posterUnavailable ?? false);
    $isEager = (bool) ($eager ?? false);

    // Hanya menerima URL endpoint poster publik yang disetujui (/api/v1/events/{uuid}/poster),
    // termasuk saat aplikasi berjalan di bawah subdirektori (mis. /backend/public/).
    // Menolak mentah-mentah raw poster_path, traversal, query/fragment asing, javascript:, data:, dan host eksternal.
    $rawUrl = isset($posterUrl) && is_string($posterUrl) ? trim($posterUrl) : '';
    $safePosterUrl = null;
    $rejectedUnsafeUrl = false;

    if ($rawUrl !== '') {
        $parsed = parse_url($rawUrl);
        $scheme = isset($parsed['scheme']) ? strtolower((string) $parsed['scheme']) : null;
        $host = isset($parsed['host']) ? strtolower((string) $parsed['host']) : null;
        $path = isset($parsed['path']) ? (string) $parsed['path'] : '';
        $hasDisallowedParts = isset($parsed['query']) || isset($parsed['fragment']) || isset($parsed['user']) || isset($parsed['pass']);

        $allowedHosts = array_values(array_unique(array_filter([
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
            strtolower((string) request()->getHost()),
        ])));
        $hasValidScheme = $scheme === null || in_array($scheme, ['http', 'https'], true);
        $hasValidOrigin = ($host === null && ! str_starts_with($rawUrl, '//'))
            || ($scheme !== null && $host !== null && in_array($host, $allowedHosts, true));

        // Kumpulkan awalan subdirektori deployment yang sah (root '', APP_URL path, request basePath/baseUrl).
        $allowedBasePaths = array_values(array_unique(array_map(
            static fn (?string $p): string => rtrim((string) $p, '/'),
            [
                '',
                (string) parse_url((string) config('app.url'), PHP_URL_PATH),
                (string) request()->getBasePath(),
                (string) request()->getBaseUrl(),
            ]
        )));

        $matchesPublicPosterRoute = false;
        if (! $hasDisallowedParts && ! str_contains($rawUrl, '\\') && ! str_contains($rawUrl, '..')) {
            foreach ($allowedBasePaths as $basePrefix) {
                $candidatePath = $path;
                if ($basePrefix !== '') {
                    if (! str_starts_with($path, $basePrefix.'/')) {
                        continue;
                    }
                    $candidatePath = substr($path, strlen($basePrefix));
                }

                if (preg_match('/\A\/api\/v1\/events\/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\/poster\z/i', $candidatePath) === 1) {
                    $matchesPublicPosterRoute = true;
                    break;
                }
            }
        }

        if ($hasValidScheme && $hasValidOrigin && $matchesPublicPosterRoute) {
            $safePosterUrl = $rawUrl;
            // Append the demo selector only after validating a clean local poster URL.
            if (request()->hasSession() && request()->session()->has(\App\Services\ExhibitionDemo::SESSION)) {
                $safePosterUrl .= '?demo=public';
            }
        } else {
            $rejectedUnsafeUrl = true;
        }
    }

    $hasValidPoster = $safePosterUrl !== null;
    $fallbackState = ($unavailableFlag || $rejectedUnsafeUrl)
        ? 'unavailable'
        : ($safeTone === 'past' ? 'past' : 'missing');
    $altText = isset($alt) && filled($alt) ? (string) $alt : 'Poster acara';
    $isPanel = $safeVariant === 'detail';
    $loadingMode = $isEager ? 'eager' : 'lazy';
@endphp
@if ($isPanel)
    <div class="ag-poster-panel" data-ag-poster-state="{{ $hasValidPoster ? 'available' : $fallbackState }}">
        <div class="ag-poster-stage ag-poster-stage--detail{{ $hasValidPoster ? '' : ' ag-poster-stage--empty' }}">
            @if ($hasValidPoster)
                <img
                    class="ag-poster-img"
                    src="{{ $safePosterUrl }}"
                    alt="{{ $altText }}"
                    loading="{{ $loadingMode }}"
                    decoding="async"
                    @if ($isEager) fetchpriority="high" @endif
                    data-ag-poster-img
                >
                <div class="ag-poster-fallback-slot" data-ag-poster-fallback-slot hidden>
                    @include('portal.events.partials.poster-fallback', [
                        'date' => $date ?? null,
                        'state' => 'unavailable',
                        'variant' => 'detail',
                        'category' => $category ?? null,
                        'timeSummary' => $timeSummary ?? null,
                    ])
                </div>
            @else
                @include('portal.events.partials.poster-fallback', [
                    'date' => $date ?? null,
                    'state' => $fallbackState,
                    'variant' => 'detail',
                    'category' => $category ?? null,
                    'timeSummary' => $timeSummary ?? null,
                ])
            @endif
        </div>
        @if ($hasValidPoster && $showAction)
            <div class="ag-poster-footer" data-ag-poster-action>
                <p class="ag-poster-caption">Poster publik ditampilkan utuh tanpa pemotongan.</p>
                <a class="ag-poster-link" href="{{ $safePosterUrl }}">
                    <span>Lihat poster acara</span>
                    @include('portal.events.partials.icon', ['name' => 'arrow-up-right', 'size' => 15])
                </a>
            </div>
        @endif
    </div>
@else
    <div
        class="ag-poster-stage ag-poster-stage--{{ $safeVariant }}{{ $hasValidPoster ? '' : ' ag-poster-stage--empty' }}"
        data-ag-poster-state="{{ $hasValidPoster ? 'available' : $fallbackState }}"
    >
        @if ($hasValidPoster)
            <img
                class="ag-poster-img"
                src="{{ $safePosterUrl }}"
                alt="{{ $altText }}"
                loading="{{ $loadingMode }}"
                decoding="async"
                @if ($isEager) fetchpriority="high" @endif
                data-ag-poster-img
            >
            <div class="ag-poster-fallback-slot" data-ag-poster-fallback-slot hidden>
                @include('portal.events.partials.poster-fallback', [
                    'date' => $date ?? null,
                    'state' => 'unavailable',
                    'variant' => $safeVariant,
                    'category' => $category ?? null,
                    'timeSummary' => $timeSummary ?? null,
                ])
            </div>
        @else
            @include('portal.events.partials.poster-fallback', [
                'date' => $date ?? null,
                'state' => $fallbackState,
                'variant' => $safeVariant,
                'category' => $category ?? null,
                'timeSummary' => $timeSummary ?? null,
            ])
        @endif
    </div>
@endif
