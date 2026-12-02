<?php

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
use App\Http\Controllers\ClassroomAvailabilityController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminSessionController::class, 'create'])->name('login');
    Route::post('/login', [AdminSessionController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
    Route::post('/logout', [AdminSessionController::class, 'destroy'])->middleware('auth:web')->name('logout');

    Route::middleware(['auth:web', 'admin.web'])->group(function (): void {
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
        Route::get('/lost-found/items/{item:public_id}/photo', [LostFoundController::class, 'itemPhoto'])->name('lost-found.photo');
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
