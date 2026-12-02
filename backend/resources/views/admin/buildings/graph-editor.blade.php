@extends('layouts.admin-auth')
@section('title','Editor Navigasi')
@section('content')
@include('admin.partials.shell-start')
@include('admin.partials.breadcrumb',['crumbs'=>[[$building->name,route('admin.buildings.show',$building)],[$floor->label,route('admin.buildings.floors.show',[$building,$floor])]],'current'=>'Editor Navigasi'])
<x-admin.page-heading title="Editor Navigasi" :description="$building->name.' · '.$floor->label" />
@if (! $image)
<p class="admin-notice">Denah raster belum tersedia atau belum bisa dibaca. <a class="admin-link" href="{{ route('admin.buildings.floors.show', [$building, $floor]) }}">Buka Detail Lantai</a> untuk memeriksa atau mengunggah denah.</p>
@elseif ($locked)
<p class="admin-notice">Graf memiliki data aktif, checkpoint, atau sambungan antarlantai. Penyuntingan langsung dikunci untuk menjaga referensi navigasi.</p>
@else
<section id="graph-editor" class="admin-panel admin-content-panel mt-4 grid min-w-0 gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
<script type="application/json" data-graph>{!! json_encode(compact('nodes','edges'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<div class="min-w-0">
<div class="flex flex-wrap gap-2 mb-2">
<button class="admin-action" type="button" data-pan aria-pressed="true">Geser denah</button>
<button class="admin-action" type="button" data-inspect aria-pressed="false">Lanjutkan pada denah</button>
<button class="admin-action" type="button" data-mode="node">Tambah titik</button>
<button class="admin-action" type="button" data-mode="edge">Hubungkan titik</button>
<button class="admin-action" type="button" data-zoom="1.25">Perbesar</button>
<button class="admin-action" type="button" data-zoom="0.8">Perkecil</button>
</div>
<p class="admin-filter-help">Pilih titik atau garis untuk menyunting. Seret titik atau isi koordinat pada formulir untuk memindahkannya. Perubahan dicatat setelah memilih Simpan objek draf.</p>
<p class="admin-filter-help mt-2">Legenda: segitiga untuk tangga, persegi untuk lift, dan lingkaran untuk titik lain. Panah menunjukkan arah koneksi.</p>
<div tabindex="0" aria-label="Area gulir denah" class="overflow-auto max-h-[65vh] border mt-2">
<svg aria-label="Denah dengan lapisan titik dan koneksi" style="display:block;width:100%;max-width:none;height:auto" preserveAspectRatio="xMidYMid meet" viewBox="0 0 {{ $image['width'] }} {{ $image['height'] }}">
<image width="100%" height="100%" href="{{ route('admin.buildings.floors.floorplan.show',[$building,$floor]) }}"/>
<g data-edges></g><g data-nodes></g>
</svg>
</div>
</div>
<form action="{{ route('admin.buildings.floors.editor.save',[$building,$floor]) }}" method="post" class="grid min-w-0 content-start gap-3">
@csrf
<input type="hidden" name="revision" value="{{ $revision }}">
<input type="hidden" name="kind"><input type="hidden" name="id">
<p data-context class="font-semibold"></p>
<label>Objek tersimpan<select class="admin-field" data-select><option value="">Pilih objek</option></select></label>
<fieldset style="min-width:0" data-fields="node" class="grid gap-2"><legend>Properti titik</legend>
<p class="admin-filter-help">Koordinat 0–1 diukur dari kiri (X) dan dari atas (Y).</p>
<label>Kode<input name="code" class="admin-field" required maxlength="32"></label>
<label>Nama (opsional)<input name="name" class="admin-field" maxlength="120"></label>
<label>Jenis titik<select name="node_type" class="admin-field">@foreach (\App\Http\Controllers\Admin\GraphEditorController::NODES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
<label>Ruangan tujuan<select name="room_id" class="admin-field"><option value="">Tanpa tautan</option>@foreach ($rooms as $room)<option value="{{ $room->id }}">{{ $room->name }}</option>@endforeach</select></label>
@foreach (['x_normalized'=>'X','y_normalized'=>'Y'] as $key=>$label)
<label>{{ $label }} (0–1)<input class="admin-field" name="{{ $key }}" type="number" min="0" max="1" step="0.000001" required></label>
@endforeach
</fieldset>
<fieldset style="min-width:0" data-fields="edge" class="grid gap-2"><legend>Properti koneksi</legend>
@foreach (['source_node_id'=>'Titik asal','target_node_id'=>'Titik tujuan'] as $key=>$label)
<label>{{ $label }}<select name="{{ $key }}" required class="admin-field"><option value="">Pilih titik</option>@foreach ($nodes as $node)<option value="{{ $node->id }}">{{ $node->code }}</option>@endforeach</select></label>
<button type="button" class="admin-action justify-self-start" data-endpoint="{{ $key }}" aria-pressed="false">{{ $key === 'source_node_id' ? 'Pilih asal pada denah' : 'Pilih tujuan pada denah' }}</button>
@endforeach
<label>Jenis koneksi<select class="admin-field" name="connection_type">@foreach (\App\Http\Controllers\Admin\GraphEditorController::EDGES as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
<label>Jarak terukur (meter)<input name="distance_meters" type="number" min="0.001" max="9999999.999" step="0.001" class="admin-field" required></label>
<label>Arah<select name="is_bidirectional" class="admin-field" required><option value="">Pilih arah</option><option value="0">Asal ke tujuan</option><option value="1">Dua arah</option></select></label>
</fieldset>
<p data-connection class="admin-filter-help"></p>
<p data-feedback role="status" class="admin-filter-help"></p>
<div class="flex flex-wrap gap-2"><button class="admin-action admin-action-primary" data-save>Simpan objek draf</button>
<button class="admin-action" type="button" data-reset>Batalkan perubahan</button></div>
</form></section>
@endif
@include('admin.partials.shell-end')
@endsection
