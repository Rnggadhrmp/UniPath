@php
    $heading = is_string($heading ?? null) && trim($heading) !== ''
        ? $heading
        : 'Kawasan Fakultas Teknik UNP';
    $disclaimer = is_string($disclaimer ?? null) && trim($disclaimer) !== ''
        ? $disclaimer
        : 'ILUSTRATIF · BUKAN PETA FAKTUAL';
    $guideTitle = is_string($guideTitle ?? null) && trim($guideTitle) !== ''
        ? $guideTitle
        : 'Eksplorasi gedung publik menuju daftar lantai dan ruang';
    $guideBody = is_string($guideBody ?? null) && trim($guideBody) !== ''
        ? $guideBody
        : 'Gunakan kolom pencarian nama atau kode gedung atau pilih gedung langsung pada daftar untuk membuka halaman detail gedung.';
    $metaNote = is_string($metaNote ?? null) && trim($metaNote) !== ''
        ? $metaNote
        : 'Atribut publik direktori (/lokasi): kode gedung & nama gedung · Urut abjad · 8 gedung per halaman.';
@endphp

<section class="loc-skyline-card" aria-labelledby="loc-skyline-heading" data-loc-illustrative="true">
    <header class="loc-skyline-head">
        <h2 id="loc-skyline-heading" class="loc-skyline-title">{{ $heading }}</h2>
        <span class="loc-disclaimer-badge">{{ $disclaimer }}</span>
    </header>
    <div class="loc-skyline-stage" aria-hidden="true">
        <div class="loc-skyline-canvas"></div>
        <p class="loc-skyline-caption">Ilustrasi arsitektural kawasan — bukan peta atau geometri faktual FT UNP</p>
    </div>
    <div class="loc-skyline-guide">
        <h3 class="loc-skyline-guide-title">{{ $guideTitle }}</h3>
        <p>{{ $guideBody }}</p>
        <p class="loc-skyline-meta">{{ $metaNote }}</p>
    </div>
</section>
