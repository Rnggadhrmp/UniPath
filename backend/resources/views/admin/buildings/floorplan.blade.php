<section class="admin-panel admin-content-panel admin-section" id="denah-lantai" aria-labelledby="floorplan-title">
    <h2 id="floorplan-title" class="text-lg font-bold">Denah lantai 2D</h2>
    <p class="admin-filter-help mt-2">Periksa kesesuaian gambar dengan kondisi fisik. Unggahan baru disimpan sebagai bahan peninjauan internal.</p>

    @if ($planImage)
        <figure class="mt-4">
            <img class="h-auto max-h-96 max-w-full rounded-lg border border-[var(--admin-border)] object-contain"
                src="{{ route('admin.buildings.floors.floorplan.show', [$building, $floor]) }}"
                width="{{ $planImage['width'] }}" height="{{ $planImage['height'] }}"
                alt="Denah {{ $floor->label }} di {{ $building->name }}">
            <figcaption class="admin-filter-help mt-2">{{ $planImage['width'] }} × {{ $planImage['height'] }} piksel</figcaption>
        </figure>
    @elseif ($floor->floorplan_available)
        <p class="admin-notice mt-4">Referensi denah tercatat. Pratinjau tersedia untuk berkas PNG, JPEG, atau WebP yang dapat dibaca.</p>
    @else
        <p class="admin-empty mt-3">Belum ada denah untuk lantai ini.</p>
    @endif

    @if ($planBlocker)
        <p class="admin-notice mt-4">{{ $planBlocker }}</p>
    @else
        <details class="mt-4" @if ($errors->has('floorplan') || $errors->has('plan_revision')) open @endif>
            <summary class="admin-action cursor-pointer">{{ $floor->floorplan_available ? 'Ganti gambar denah' : 'Unggah gambar denah' }}</summary>
            <form method="POST" enctype="multipart/form-data"
                action="{{ route('admin.buildings.floors.floorplan.store', [$building, $floor]) }}" class="mt-4 grid gap-3">
                @csrf
                <input type="hidden" name="plan_revision" value="{{ hash('sha256', (string) $floor->floorplan_path) }}">
                <div class="min-w-0">
                    <label for="floorplan-file" class="text-sm font-semibold">Berkas denah</label>
                    <input id="floorplan-file" name="floorplan" class="admin-field" type="file"
                        accept="image/png,image/jpeg,image/webp" required
                        aria-describedby="floorplan-help @error('floorplan') floorplan-error @enderror"
                        @error('floorplan') aria-invalid="true" @enderror>
                    <p id="floorplan-help" class="admin-filter-help mt-2">Gunakan gambar yang tajam dengan orientasi yang tepat. PNG, JPEG, atau WebP, maksimal 4 MB dan 4.096 × 4.096 piksel.</p>
                    @include('admin.buildings.field-error', ['name' => 'floorplan'])
                    @include('admin.buildings.field-error', ['name' => 'plan_revision'])
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="admin-action admin-action-primary">{{ $floor->floorplan_available ? 'Simpan penggantian' : 'Simpan denah' }}</button>
                    <a class="admin-action" href="{{ route('admin.buildings.floors.show', [$building, $floor]).'#denah-lantai' }}">Batal</a>
                </div>
            </form>
        </details>
    @endif
</section>
