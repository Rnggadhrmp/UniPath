<?php

use App\Http\Controllers\EventWorkflowController;
use App\Http\Middleware\RequireEventManagement;
use App\Http\Controllers\Admin\AdminSessionController;
use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\FacilityReportController;
use App\Http\Controllers\Admin\FloorActivationController;
use App\Http\Controllers\Admin\FloorPlanController;
use App\Http\Controllers\Admin\GraphEditorController;
use App\Http\Controllers\Admin\InfrastructureController;
use App\Http\Controllers\Admin\InterFloorConnectionController;
use App\Http\Controllers\Admin\LostFoundController;
use App\Http\Controllers\Admin\QrCheckpointController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\CampusAssistantController;
use App\Http\Controllers\ClassroomAvailabilityController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\StudentClassroomController;
use App\Http\Controllers\StudentFacilityReportController;
use App\Http\Controllers\StudentFacilityReportSubmissionController;
use App\Http\Controllers\StudentLostFoundClaimController;
use App\Http\Controllers\StudentLostFoundReportController;
use App\Http\Controllers\StudentLostFoundSubmissionController;
use App\Http\Controllers\StudentNotificationController;
use App\Http\Controllers\StudentReservationController;
use App\Http\Controllers\StudentReservationOperationController;
use App\Http\Controllers\StudentProfileController;
use App\Http\Controllers\StudentRecoveryController;
use App\Http\Controllers\StudentSessionController;
use App\Http\Middleware\EnsureStudentPortalSession;
use Illuminate\Support\Facades\Route;

Route::get('/', PortalController::class)->name('portal.home');
Route::get('/asisten', [CampusAssistantController::class, 'index'])->name('portal.assistant.index');
Route::post('/asisten/tanya', [CampusAssistantController::class, 'ask'])
    ->middleware('throttle:campus-intent')->block(20, 10)->name('portal.assistant.ask');
Route::post('/asisten/cabut-izin', [CampusAssistantController::class, 'revoke'])
    ->middleware('throttle:campus-intent')->block(20, 10)->name('portal.assistant.revoke');
Route::post('/asisten/setujui', [CampusAssistantController::class, 'confirm'])
    ->middleware('throttle:campus-intent')->block(20, 10)->name('portal.assistant.confirm');
Route::post('/asisten/percakapan-baru', [CampusAssistantController::class, 'reset'])->block(20, 10)->name('portal.assistant.reset');
Route::post('/asisten/lokasi', [CampusAssistantController::class, 'search'])
    ->defaults('tool', 'lokasi')->middleware('throttle:12,1')->name('portal.assistant.lokasi');
Route::post('/asisten/agenda', [CampusAssistantController::class, 'search'])
    ->defaults('tool', 'agenda')->middleware('throttle:12,1')->name('portal.assistant.agenda');
Route::get('/acara', [PortalController::class, 'events'])->name('portal.events.index');
Route::get('/acara/{publicId}', [PortalController::class, 'event'])->name('portal.events.show');
Route::get('/lokasi', [PortalController::class, 'locations'])->name('portal.locations.index');
Route::get('/lokasi/{code}/ruang/{roomId}', [PortalController::class, 'location'])->whereNumber('roomId')->name('portal.locations.room');
Route::get('/lokasi/{code}', [PortalController::class, 'location'])->name('portal.locations.show');
Route::get('/barang-hilang', [PortalController::class, 'lostFoundItems'])->name('portal.lost-found.index');
Route::get('/barang-hilang/{publicId}', [PortalController::class, 'lostFoundItem'])->name('portal.lost-found.show');
Route::get('/lupa-kata-sandi', [StudentRecoveryController::class, 'show'])->name('portal.recovery');
Route::post('/lupa-kata-sandi', [StudentRecoveryController::class, 'reset'])->middleware('throttle:student-recovery')->name('portal.recovery.reset');
Route::get('/masuk', [StudentSessionController::class, 'create'])->name('portal.login');
Route::post('/masuk/demo', [StudentSessionController::class, 'demo'])->middleware('throttle:student-web-login')->name('portal.login.demo');
Route::post('/masuk', [StudentSessionController::class, 'store'])->middleware('throttle:student-web-login')->name('portal.login.store');
Route::middleware(EnsureStudentPortalSession::class)->group(function (): void {
    Route::middleware(RequireEventManagement::class)->controller(EventWorkflowController::class)->prefix('akun/agenda')->name('agenda.')->group(function () {
        Route::get('/ajukan', 'form')->name('form');
        Route::post('/ajukan', 'submit')->middleware('throttle:5,1,agenda-submit-')->name('submit');
        Route::get('/pengajuan', 'submissions')->name('submissions');
        Route::get('/kelola', 'submissions')->name('manage');
        Route::get('/pengajuan/{uuid}', 'submission')->name('submission');
        Route::get('/pengajuan/{uuid}/poster', 'poster')->name('poster');
        Route::get('/{uuid}/daftar', 'confirm')->name('confirm');
        Route::post('/{uuid}/daftar', 'change')->middleware('throttle:10,1,agenda-register-')->name('register');
        Route::get('/pendaftaran', 'registrations')->name('registrations');
        Route::get('/pendaftaran/{uuid}', 'registration')->name('registration');
        Route::post('/pendaftaran/{uuid}/batal', 'change')->middleware('throttle:10,1,agenda-cancel-')->name('cancel');
        Route::get('/{uuid}/peserta', 'participants')->middleware('throttle:40,1,agenda-participants-')->name('participants');
        Route::post('/{uuid}/csv', 'participants')->middleware('throttle:3,1,agenda-csv-')->name('csv');
    });

    Route::post('/asisten/ruang', [CampusAssistantController::class, 'search'])
        ->defaults('tool', 'ruang')->middleware('throttle:12,1')->name('portal.assistant.ruang');
    Route::prefix('akun/profil')->name('portal.profile.')->controller(StudentProfileController::class)->group(function (): void {
        Route::get('/', 'show')->name('show');
        Route::get('/foto', 'photo')->name('photo');
        Route::patch('/kontak', 'contact')->middleware('throttle:6,1,profile-contact')->name('contact');
        Route::put('/kata-sandi', 'password')->middleware('throttle:student-password')->name('password');
        Route::post('/foto', 'upload')->middleware('throttle:8,1,profile-photo')->name('upload');
        Route::delete('/foto', 'remove')->name('remove');
    });
    Route::get('/akun', [StudentSessionController::class, 'account'])->name('portal.account');
    Route::get('/akun/notifikasi', StudentNotificationController::class)->name('portal.notifications.index');
    Route::post('/akun/notifikasi/baca-semua', [StudentNotificationController::class, 'readAll'])->name('portal.notifications.read-all');
    Route::post('/akun/notifikasi/{id}/baca', [StudentNotificationController::class, 'read'])->name('portal.notifications.read');
    Route::get('/cari-ruang', StudentClassroomController::class)->name('portal.classrooms.index');
    Route::get('/cari-ruang/{room}/reservasi', [StudentReservationOperationController::class, 'create'])
        ->whereNumber('room')->name('portal.reservations.create');
    Route::post('/cari-ruang/{room}/reservasi', [StudentReservationOperationController::class, 'store'])
        ->whereNumber('room')->name('portal.reservations.store');
    Route::get('/riwayat-laporan', [StudentFacilityReportController::class, 'index'])->name('portal.reports.index');
    Route::get('/akun/laporan-fasilitas/baru', [StudentFacilityReportSubmissionController::class, 'create'])->name('portal.reports.create');
    Route::post('/akun/laporan-fasilitas', [StudentFacilityReportSubmissionController::class, 'store'])->name('portal.reports.store');
    Route::get('/riwayat-laporan/{publicId}', [StudentFacilityReportController::class, 'show'])->name('portal.reports.show');
    Route::get('/riwayat-reservasi', [StudentReservationController::class, 'index'])->name('portal.reservations.index');
    Route::get('/riwayat-reservasi/{reference}', [StudentReservationController::class, 'show'])->name('portal.reservations.show');
    Route::get('/riwayat-reservasi/{reference}/batal', [StudentReservationOperationController::class, 'confirmCancellation'])
        ->whereNumber('reference')->name('portal.reservations.cancel.confirm');
    Route::post('/riwayat-reservasi/{reference}/batal', [StudentReservationOperationController::class, 'cancel'])
        ->whereNumber('reference')->name('portal.reservations.cancel');
    Route::get('/akun/barang-hilang', [StudentLostFoundReportController::class, 'index'])->name('portal.lost-found.mine');
    Route::get('/akun/barang-hilang/laporan/baru', [StudentLostFoundSubmissionController::class, 'create'])
        ->defaults('reportType', 'lost')->name('portal.lost-found.lost.create');
    Route::post('/akun/barang-hilang/laporan', [StudentLostFoundSubmissionController::class, 'store'])
        ->defaults('reportType', 'lost')->name('portal.lost-found.lost.store');
    Route::get('/akun/barang-temuan/laporan/baru', [StudentLostFoundSubmissionController::class, 'create'])
        ->defaults('reportType', 'found')->name('portal.lost-found.found.create');
    Route::post('/akun/barang-temuan/laporan', [StudentLostFoundSubmissionController::class, 'store'])
        ->defaults('reportType', 'found')->name('portal.lost-found.found.store');
    Route::get('/akun/barang-hilang/{publicId}', [StudentLostFoundReportController::class, 'show'])->name('portal.lost-found.mine.show');
    Route::get('/akun/klaim-barang-hilang', [StudentLostFoundClaimController::class, 'index'])->name('portal.lost-found.claims');
    Route::get('/akun/klaim-barang-hilang/{publicId}', [StudentLostFoundClaimController::class, 'show'])->name('portal.lost-found.claims.show');
});
Route::post('/keluar', [StudentSessionController::class, 'destroy'])->middleware('auth:student')->name('portal.logout');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminSessionController::class, 'create'])->name('login');
    Route::post('/login', [AdminSessionController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
    Route::post('/logout', [AdminSessionController::class, 'destroy'])->middleware('auth:admin')->name('logout');

    Route::middleware(['auth:admin', 'admin.web', 'can:use-admin-web-session'])->group(function (): void {
        Route::get('/pemulihan-mahasiswa', [StudentRecoveryController::class, 'index'])->name('recovery');
        Route::post('/pemulihan-mahasiswa', [StudentRecoveryController::class, 'manage'])->middleware('throttle:10,1,staff-recovery')->block(10, 5)->name('recovery.manage');
        Route::get('schedules/availability', ClassroomAvailabilityController::class)->name('schedules.preview');
        Route::resource('schedules', ScheduleController::class)->except('show');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->whereNumber('reservation')->name('reservations.show');
        Route::patch('/reservations/{reservation}/decision', [ReservationController::class, 'decide'])->whereNumber('reservation')->name('reservations.decide');
        Route::get('/reports', [FacilityReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{report}', [FacilityReportController::class, 'show'])->whereNumber('report')->name('reports.show');
        Route::post('/reports/{report}/status', [FacilityReportController::class, 'transition'])->whereNumber('report')->name('reports.transition');
        Route::get('/reports/{report}/attachments/{attachment}', [FacilityReportController::class, 'attachment'])->whereNumber(['report', 'attachment'])->name('reports.attachments.show');
        Route::get('/lost-found', [LostFoundController::class, 'index'])->name('lost-found.index');
        Route::get('/lost-found/items/{item:public_id}', [LostFoundController::class, 'show'])->name('lost-found.show');
        Route::get('/lost-found/items/{item:public_id}/images/{photo}', [\App\Http\Controllers\LostFoundPhotoController::class, 'review'])
            ->whereUuid('photo')->name('lost-found.review-image');
        Route::delete('/lost-found/items/{item:public_id}/images/{photo}', [\App\Http\Controllers\LostFoundPhotoController::class, 'remove'])
            ->whereUuid('photo')->name('lost-found.remove-image');
        Route::get('/lost-found/items/{item:public_id}/photo', [LostFoundController::class, 'itemPhoto'])->name('lost-found.photo');
        Route::patch('/lost-found/items/{item:public_id}/photos', [LostFoundController::class, 'photos'])->name('lost-found.photos');
        Route::post('/lost-found/items/{item:public_id}/moderation', [LostFoundController::class, 'moderate'])->name('lost-found.moderate');
        Route::get('/lost-found/claims/{claim:public_id}/evidence', [LostFoundController::class, 'claimEvidence'])->name('lost-found.claim-evidence');
        Route::post('/lost-found/claims/{claim:public_id}/decision', [LostFoundController::class, 'decideClaim'])->name('lost-found.claim-decision');
        Route::post('/lost-found/items/{item:public_id}/return-confirmation', [LostFoundController::class, 'confirmReturn'])->name('lost-found.return-confirmation');
        Route::get('/buildings', [BuildingController::class, 'index'])->name('buildings.index');
        Route::get('/buildings/create', [BuildingController::class, 'create'])->name('buildings.create');
        Route::post('/buildings', [BuildingController::class, 'store'])->name('buildings.store');
        Route::get('/buildings/{building}/edit', [BuildingController::class, 'edit'])->whereNumber('building')->name('buildings.edit');
        Route::put('/buildings/{building}', [BuildingController::class, 'update'])->whereNumber('building')->name('buildings.update');
        Route::post('/buildings/{building}/coordinates/verify', [BuildingController::class, 'verifyCoordinates'])->whereNumber('building')->name('buildings.coordinates.verify');
        Route::post('/buildings/{building}/publish', [BuildingController::class, 'publish'])->whereNumber('building')->name('buildings.publish');
        Route::post('/buildings/{building}/unpublish', [BuildingController::class, 'unpublish'])->whereNumber('building')->name('buildings.unpublish');
        Route::get('/buildings/{building}', [BuildingController::class, 'show'])->whereNumber('building')->name('buildings.show');
        Route::get('/buildings/{building}/survey', [BuildingController::class, 'survey'])->whereNumber('building')->name('buildings.survey');
        Route::get('/buildings/{building}/inter-floor-connections', [InterFloorConnectionController::class, 'index'])->whereNumber('building')->name('buildings.inter-floor-connections.index');
        Route::post('/buildings/{building}/inter-floor-connections', [InterFloorConnectionController::class, 'store'])->whereNumber('building')->name('buildings.inter-floor-connections.store');
        Route::patch('/buildings/{building}/inter-floor-connections/{edge}', [InterFloorConnectionController::class, 'update'])->whereNumber(['building', 'edge'])->name('buildings.inter-floor-connections.update');
        Route::delete('/buildings/{building}/inter-floor-connections/{edge}', [InterFloorConnectionController::class, 'destroy'])->whereNumber(['building', 'edge'])->name('buildings.inter-floor-connections.destroy');
        Route::get('/buildings/{building}/floors/{floor}', [BuildingController::class, 'showFloor'])->whereNumber(['building', 'floor'])->name('buildings.floors.show');
        Route::middleware(RequireEventManagement::class)->controller(EventWorkflowController::class)->prefix('events/submissions')->name('agenda.')->group(function () {
            Route::get('/', 'submissions')->name('submissions');
            Route::get('/{uuid}', 'submission')->name('submission');
            Route::get('/{uuid}/poster', 'poster')->name('poster');
            Route::post('/{uuid}/approve', 'decide')->middleware('throttle:20,1,agenda-approve-')->name('approve');
            Route::post('/{uuid}/reject', 'decide')->middleware('throttle:20,1,agenda-reject-')->name('reject');
            Route::get('/{uuid}/participants', 'participants')->middleware('throttle:60,1,agenda-participants-')->name('participants');
            Route::post('/{uuid}/csv', 'participants')->middleware('throttle:5,1,agenda-csv-')->name('csv');
            Route::post('/{uuid}/quota', 'manage')->middleware('throttle:10,1,agenda-quota-')->name('quota');
            Route::post('/{uuid}/cancel', 'manage')->middleware('throttle:10,1,agenda-stop-')->name('stop');
        });

        Route::get('/events/{event}/poster', [EventController::class, 'poster'])->name('events.poster');
        Route::get('/events/{event}/confirm-delete', [EventController::class, 'confirmDelete'])->name('events.confirm-delete');
        Route::patch('/events/{event}/publication', [EventController::class, 'publication'])->name('events.publication');
        Route::resource('events', EventController::class);
        Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
        Route::get('/rooms/create', [InfrastructureController::class, 'createRoom'])->name('rooms.create');
        Route::post('/rooms', [InfrastructureController::class, 'storeRoom'])->name('rooms.store');
        Route::get('/rooms/{room}/edit', [InfrastructureController::class, 'editRoom'])->whereNumber('room')->name('rooms.edit');
        Route::put('/rooms/{room}', [InfrastructureController::class, 'updateRoom'])->whereNumber('room')->name('rooms.update');
        Route::get('/buildings/{building}/floors/create', [InfrastructureController::class, 'createFloor'])->whereNumber('building')->name('buildings.floors.create');
        Route::post('/buildings/{building}/floors', [InfrastructureController::class, 'storeFloor'])->whereNumber('building')->name('buildings.floors.store');
        Route::get('/buildings/{building}/floors/{floor}/edit', [InfrastructureController::class, 'editFloor'])->whereNumber(['building', 'floor'])->name('buildings.floors.edit');
        Route::put('/buildings/{building}/floors/{floor}', [InfrastructureController::class, 'updateFloor'])->whereNumber(['building', 'floor'])->name('buildings.floors.update');
        Route::patch('/buildings/{building}/floors/{floor}/activation', [FloorActivationController::class, 'update'])->whereNumber(['building', 'floor'])->name('buildings.floors.activation');
        Route::get('/buildings/{building}/floors/{floor}/floorplan', [FloorPlanController::class, 'show'])->whereNumber(['building', 'floor'])->name('buildings.floors.floorplan.show');
        Route::post('/buildings/{building}/floors/{floor}/floorplan', [FloorPlanController::class, 'store'])->whereNumber(['building', 'floor'])->name('buildings.floors.floorplan.store');
        Route::get('/buildings/{building}/floors/{floor}/editor', [GraphEditorController::class, 'show'])->whereNumber(['building', 'floor'])->name('buildings.floors.editor');
        Route::post('/buildings/{building}/floors/{floor}/editor', [GraphEditorController::class, 'save'])->whereNumber(['building', 'floor'])->name('buildings.floors.editor.save');
        Route::get('/qr-checkpoints', [QrCheckpointController::class, 'index'])->name('qr-checkpoints.index');
    });
});
