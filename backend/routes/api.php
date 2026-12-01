<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\NavigationController;
use App\Http\Controllers\Api\V1\FacilityReportController;
use App\Http\Controllers\Api\V1\EventController as PublicEventController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');

    Route::middleware(['auth:sanctum', 'account.active', 'role:student,lecturer'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::prefix('v1')->group(function (): void {
    Route::get('/events/categories', [PublicEventController::class, 'categories'])->name('api.v1.events.categories');
    Route::get('/events/{publicId}/poster', [PublicEventController::class, 'poster'])
        ->whereUuid('publicId')->name('api.v1.events.poster');
    Route::get('/events/{publicId}', [PublicEventController::class, 'show'])
        ->whereUuid('publicId')->name('api.v1.events.show');
    Route::get('/events', [PublicEventController::class, 'index'])->name('api.v1.events.index');
    Route::middleware(['auth:sanctum', 'account.active', 'role:student,lecturer'])->group(function (): void {
        Route::get('/notifications', [\App\Http\Controllers\Api\V1\NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [\App\Http\Controllers\Api\V1\NotificationController::class, 'unread']);
        Route::patch('/notifications/read-all', [\App\Http\Controllers\Api\V1\NotificationController::class, 'readAll']);
        Route::patch('/notifications/{id}/read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'read'])->whereNumber('id');
        Route::get('/reservations/rooms', [\App\Http\Controllers\Api\V1\ReservationController::class, 'rooms']);
        Route::get('/reservations', [\App\Http\Controllers\Api\V1\ReservationController::class, 'index']);
        Route::post('/reservations', [\App\Http\Controllers\Api\V1\ReservationController::class, 'store'])->middleware('throttle:5,1');
        Route::get('/reservations/{id}', [\App\Http\Controllers\Api\V1\ReservationController::class, 'show'])->whereNumber('id');
        Route::patch('/reservations/{id}/cancel', [\App\Http\Controllers\Api\V1\ReservationController::class, 'cancel'])->whereNumber('id');
        Route::get('/report-categories', [FacilityReportController::class, 'categories'])->name('api.v1.report-categories.index');
        Route::get('/reports', [FacilityReportController::class, 'index'])->name('api.v1.reports.index');
        Route::post('/reports', [FacilityReportController::class, 'store'])->middleware('throttle:5,1')->name('api.v1.reports.store');
        Route::get('/reports/{report}', [FacilityReportController::class, 'show'])->name('api.v1.reports.show');
        Route::get('/reports/{report}/attachments/{attachment}', [FacilityReportController::class, 'attachment'])->whereNumber('attachment')->name('api.v1.reports.attachments.show');
    });
    Route::get('rooms/availability', \App\Http\Controllers\ClassroomAvailabilityController::class)
        ->middleware(['auth:sanctum', 'account.active', 'role:student,lecturer']);
    Route::get('/buildings', [NavigationController::class, 'buildings']);
    Route::get('/buildings/{buildingId}', [NavigationController::class, 'building'])->whereNumber('buildingId');
    Route::get('/buildings/{buildingId}/graph', [NavigationController::class, 'graph'])->whereNumber('buildingId');
    Route::get('/buildings/{buildingId}/floors/{floorId}/floorplan', [NavigationController::class, 'floorplan'])
        ->whereNumber('buildingId')
        ->whereNumber('floorId');
    Route::get('/locations/search', [NavigationController::class, 'searchLocations']);
    Route::get('/qr/{code}', [NavigationController::class, 'qr'])
        ->where('code', '[A-Za-z0-9_-]{1,128}')
        ->middleware('throttle:qr-resolution');
});
