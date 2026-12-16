@php
    $planStatusLabel = $planImage
        ? 'Pratinjau tersedia'
        : ($floor->floorplan_available ? 'Referensi tercatat' : 'Belum diunggah');
    $planStatusTone = $planImage
        ? 'dash-badge-dot--positive'
        : ($floor->floorplan_available ? 'dash-badge-dot--warning' : '');
@endphp

<section class="dash-card" id="denah-lantai" aria-labelledby="floorplan-title">
    <div class="dash-card-header">
        <div>
            <h2 id="floorplan-title">Denah lantai 2D</h2>
            <p class="dash-card-sub">Periksa kesesuaian gambar dengan kondisi fisik. Unggahan baru disimpan sebagai bahan peninjauan internal.</p>
        </div>
        <span class="dash-badge-dot {{ $planStatusTone }}">{{ $planStatusLabel }}</span>
    </div>

    <div class="ev-editorial-rule" aria-hidden="true"></div>

    {{-- Preview Stage + Real File Metadata Panel --}}
    <div class="fl-plan-showcase">
        <div class="fl-plan-stage">
            @if ($planImage)
                <figure>
                    <img
                        src="{{ route('admin.buildings.floors.floorplan.show', [$building, $floor]) }}"
                        width="{{ $planImage['width'] }}"
                        height="{{ $planImage['height'] }}"
                        alt="Denah {{ $floor->label ?: 'Lantai '.$floor->floor_number }} di {{ $building->name }}">
                    <figcaption class="fl-plan-caption">{{ $planImage['width'] }} × {{ $planImage['height'] }} piksel · {{ strtoupper((string) ($planImage['mime'] ?? 'RASTER')) }}</figcaption>
                </figure>
            @elseif ($floor->floorplan_available)
                <div class="fl-plan-empty">
                    <svg viewBox="0 0 48 48" fill="none" aria-hidden="true">
                        <rect x="6" y="10" width="36" height="28" rx="4" stroke="currentColor" stroke-width="2" />
                        <path d="M18 10V38M30 10V38M18 24H30" stroke="currentColor" stroke-width="1.6" stroke-dasharray="3 3" />
                    </svg>
                    <strong>Referensi denah tercatat</strong>
                    <p class="ev-field-help">Pratinjau tersedia untuk berkas PNG, JPEG, atau WebP yang dapat dibaca.</p>
                </div>
            @else
                <div class="fl-plan-empty">
                    <svg viewBox="0 0 48 48" fill="none" aria-hidden="true">
                        <rect x="6" y="10" width="36" height="28" rx="4" stroke="currentColor" stroke-width="2" stroke-dasharray="4 4" />
                        <path d="M24 18V30M18 24H30" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>
                    <strong>Belum ada denah untuk lantai ini.</strong>
                    <p class="ev-field-help">Unggah berkas denah 2D pada lantai nonaktif sebelum memetakan titik navigasi.</p>
                </div>
            @endif
        </div>

        <aside class="fl-plan-meta" aria-label="Metadata berkas denah">
            <h3>Metadata berkas saat ini</h3>
            <dl>
                <div>
                    <dt>Resolusi raster</dt>
                    <dd>{{ $planImage ? $planImage['width'].' × '.$planImage['height'].' piksel' : 'Belum tersedia' }}</dd>
                </div>
                <div>
                    <dt>Dimensi fisik</dt>
                    <dd>{{ ($floor->width_m !== null && $floor->height_m !== null) ? $floor->width_m.' × '.$floor->height_m.' m' : 'Belum tercatat' }}</dd>
                </div>
                <div>
                    <dt>Format diterima</dt>
                    <dd>PNG, JPEG, atau WebP (maks. 4 MB)</dd>
                </div>
                <div>
                    <dt>Batas dimensi</dt>
                    <dd>Maks. 4.096 × 4.096 piksel</dd>
                </div>
                <div>
                    <dt>Proteksi revisi</dt>
                    <dd>plan_revision (SHA-256) aktif</dd>
                </div>
            </dl>
        </aside>
    </div>

    {{-- Upload / Replace Controls (Strictly Matching Laravel FloorPlanController) --}}
    @if ($planBlocker)
        <div class="cm-quiet-warn">
            {{ $planBlocker }}
        </div>
    @else
        <details class="fl-upload-details" @if ($errors->has('floorplan') || $errors->has('plan_revision')) open @endif>
            <summary class="admin-action cursor-pointer">
                {{ $floor->floorplan_available ? 'Ganti gambar denah' : 'Unggah gambar denah' }}
            </summary>

            <form method="POST" enctype="multipart/form-data"
                action="{{ route('admin.buildings.floors.floorplan.store', [$building, $floor]) }}" class="fl-upload-panel">
                @csrf
                <input type="hidden" name="plan_revision" value="{{ hash('sha256', (string) $floor->floorplan_path) }}">

                <div class="ev-form-field">
                    <label for="floorplan-file">Berkas denah *</label>
                    <input id="floorplan-file" name="floorplan" class="admin-field" type="file"
                        accept="image/png,image/jpeg,image/webp" required
                        aria-describedby="floorplan-help @error('floorplan') floorplan-error @enderror"
                        @error('floorplan') aria-invalid="true" @enderror>
                    <p id="floorplan-help" class="ev-field-help">Gunakan gambar yang tajam dengan orientasi yang tepat. PNG, JPEG, atau WebP, maksimal 4 MB dan 4.096 × 4.096 piksel. Sistem mendukung unggah baru dan penggantian berkas; penghapusan berkas terpisah tidak tersedia.</p>
                    @include('admin.buildings.field-error', ['name' => 'floorplan'])
                    @include('admin.buildings.field-error', ['name' => 'plan_revision'])
                </div>

                <div class="ev-actions-bar">
                    <button type="submit" class="admin-action admin-action-primary">
                        {{ $floor->floorplan_available ? 'Simpan penggantian' : 'Simpan denah' }}
                    </button>
                    <a class="admin-action" href="{{ route('admin.buildings.floors.show', [$building, $floor]).'#denah-lantai' }}">Batal</a>
                </div>
            </form>
        </details>
    @endif
</section>
