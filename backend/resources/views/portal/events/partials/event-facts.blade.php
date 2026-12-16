@php
    $sectionHeading = isset($heading) && filled($heading) ? (string) $heading : 'Jadwal dan lokasi';
    $sectionHeadingId = isset($headingId) && is_string($headingId) && preg_match('/\A[a-z][a-z0-9\-]*\z/i', $headingId) === 1
        ? $headingId
        : 'jadwal-acara';
    $showStatus = (bool) ($includeStatus ?? true);
    $location = $event->location ?? null;
    $organizer = $event->organizer ?? null;
    $category = $event->category ?? null;
@endphp
<section class="ag-facts" aria-labelledby="{{ $sectionHeadingId }}">
    <div class="ag-facts-head">
        <h2 id="{{ $sectionHeadingId }}" class="ag-facts-title">{{ $sectionHeading }}</h2>
        <p class="ag-facts-note">Zona waktu WIB</p>
    </div>
    <dl class="ag-facts-list">
        <div class="ag-facts-item">
            <dt class="ag-facts-label">Waktu</dt>
            <dd class="ag-facts-value">@include('portal.events.time', ['event' => $event])</dd>
        </div>
        @if (filled($location))
            <div class="ag-facts-item">
                <dt class="ag-facts-label">Lokasi</dt>
                <dd class="ag-facts-value">{{ $location }}</dd>
            </div>
        @endif
        @if (filled($organizer))
            <div class="ag-facts-item">
                <dt class="ag-facts-label">Penyelenggara</dt>
                <dd class="ag-facts-value">{{ $organizer }}</dd>
            </div>
        @endif
        @if (($includeCategory ?? true) && filled($category))
            <div class="ag-facts-item">
                <dt class="ag-facts-label">Kategori</dt>
                <dd class="ag-facts-value">{{ $category }}</dd>
            </div>
        @endif
        @if ($showStatus && isset($now))
            <div class="ag-facts-item">
                <dt class="ag-facts-label">Status</dt>
                <dd class="ag-facts-value">@include('portal.events.partials.temporal-status', ['event' => $event, 'now' => $now])</dd>
            </div>
        @endif
    </dl>
</section>
