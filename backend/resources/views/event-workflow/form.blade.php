<form class="ew-grid" action="{{ route('agenda.submit') }}" method="post" enctype="multipart/form-data" data-event-form>
@csrf
<input type="hidden" name="request_id" value="{{ old('request_id', (string) Str::uuid()) }}">
<section class="ew-panel">
<h2>Informasi kegiatan</h2>
@foreach(['title'=>['Nama kegiatan',180],'category'=>['Kategori kegiatan',80],'organizer'=>['Organisasi penyelenggara',150]] as $key=>[$label,$max])
<label>{{ $label }}<input name="{{ $key }}" required maxlength="{{ $max }}" value="{{ old($key) }}"></label>
@endforeach
<div class="ew-pair">
@foreach(['starts_at'=>'Mulai','ends_at'=>'Selesai'] as $key=>$label)
<label>{{ $label }} · WIB<input type="datetime-local" name="{{ $key }}" required value="{{ old($key) }}"></label>
@endforeach
</div>
<label>Lokasi kegiatan<input name="location" maxlength="255" required value="{{ old('location') }}"></label>
<label>Deskripsi kegiatan<textarea name="description" maxlength="10000" rows="4" required>{{ old('description') }}</textarea></label>
<label>Tautan informasi resmi (opsional)<input type="url" name="information_url" maxlength="2048" value="{{ old('information_url') }}"></label>
<h2>Pendaftaran peserta</h2>
<label for="event-mode">Metode pendaftaran</label>
<select name="mode" id="event-mode" required>
@foreach(\App\Models\EventSubmission::MODES as $value=>$label)
<option value="{{ $value }}" @selected(old('mode','internal')===$value)>{{ $label }}</option>
@endforeach
</select>
<p>Kegiatan berbayar wajib menggunakan situs resmi penyelenggara.</p>
<fieldset data-method="internal"><legend>Melalui UniPath · mahasiswa aktif</legend>
<label>Kuota peserta<input type="number" min="1" name="quota" value="{{ old('quota') }}"></label>
<div class="ew-pair">
@foreach(['opens_at'=>'Dibuka','closes_at'=>'Batas pendaftaran'] as $key=>$label)
<label>{{ $label }} · WIB<input type="datetime-local" name="{{ $key }}" value="{{ old($key) }}"></label>
@endforeach
</div>
<label for="event-cancel">Pembatalan mandiri</label><select id="event-cancel" name="allow_cancel"><option value="">Pilih kebijakan</option><option value="1" @selected(old('allow_cancel')==='1')>Sampai pendaftaran ditutup</option><option value="0" @selected(old('allow_cancel')==='0')>Tidak diizinkan</option></select>
<label><input type="checkbox" value="1" name="free"> Kegiatan ini gratis untuk semua peserta.</label></fieldset>
<fieldset data-method="external"><legend>Pendaftaran eksternal</legend>
<label>Tautan pendaftaran resmi<input name="external_url" type="url" maxlength="2048" placeholder="https://" value="{{ old('external_url') }}"></label></fieldset>
</section>
<section class="ew-panel"><h2>Kontak privat</h2><p>Hanya untuk verifikasi Admin.</p>
<label>Nama penanggung jawab<input name="contact_name" required maxlength="150" value="{{ old('contact_name') }}"></label>
<label>Kontak penanggung jawab<input name="contact_value" required maxlength="254" placeholder="Email atau nomor telepon" value="{{ old('contact_value') }}"></label>
<h2>Poster kegiatan</h2><p>JPG, PNG atau WebP · maks. 4 MB, 4096 × 4096 piksel. Jangan tampilkan kontak pribadi pada materi publik.</p>
<label>Pilih poster<input type="file" name="poster" required accept="image/jpeg,image/png,image/webp"></label>
<p>Agenda terbit setelah organisasi dan informasi kegiatan diverifikasi Admin.</p>
<button class="ew-btn">Kirim pengajuan</button>
<a class="ew-history" href="{{ route('agenda.submissions') }}">Riwayat pengajuan</a></section>
</form>
