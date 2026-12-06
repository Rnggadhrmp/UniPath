@php
    $studentSession = \App\Http\Middleware\EnsureStudentPortalSession::marked(request())
        && \App\Http\Middleware\EnsureStudentPortalSession::activeStudent(request());
@endphp

<aside class="location-note campus-report-actions" aria-labelledby="tindakan-laporan-barang">
    <h2 id="tindakan-laporan-barang">Lapor dan pantau barang</h2>
    @if ($studentSession)
        <ul>
            <li><a class="event-action" href="{{ route('portal.lost-found.lost.create') }}">Laporkan barang hilang</a></li>
            <li><a class="event-action" href="{{ route('portal.lost-found.found.create') }}">Laporkan barang temuan</a></li>
            <li><a class="event-action" href="{{ route('portal.lost-found.mine') }}">Riwayat laporan saya</a></li>
        </ul>
    @else
        <p>Masuk dengan akun mahasiswa aktif untuk membuat laporan dan melihat riwayatnya.</p>
        @if (! request()->user('student'))
            <a class="event-action" href="{{ route('portal.login') }}">Masuk ke akun mahasiswa</a>
        @endif
    @endif
    <p class="campus-claim-note">Pengajuan klaim tersedia di aplikasi UniPath Android.</p>
</aside>
