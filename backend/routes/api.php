<?php

use App\Http\Controllers\EventWorkflowController;
use App\Http\Middleware\RequireEventManagement;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\NavigationController;
use App\Http\Controllers\Api\V1\FacilityReportController;
use App\Http\Controllers\Api\V1\EventController as PublicEventController;
use App\Http\Controllers\Api\V1\LostFoundController;
use App\Http\Controllers\CampusAssistantController;
use App\Http\Middleware\MobileAssistantSession;
use App\Http\Controllers\Api\V1\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login')->name('api.login.store');
    Route::get('/demo', static fn () => response()->json([
        'success' => true, 'data' => ['enabled' => \App\Services\ExhibitionDemo::generation() !== null],
    ])->header('Cache-Control', 'no-store'))->middleware('throttle:30,1,demo-status-');
    Route::post('/demo', [AuthController::class, 'demo'])->middleware('throttle:auth-login')->name('api.login.demo');

    Route::middleware(['auth:sanctum', 'account.active', 'role:student,lecturer'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::prefix('v1')->group(function (): void {
    Route::get('/lost-found/items/{publicId}/images/{photo}', [\App\Http\Controllers\LostFoundPhotoController::class, 'show'])
        ->whereUuid('publicId')->whereUuid('photo')->name('api.v1.lost-found.gallery');
    Route::get('/lost-found/categories', [LostFoundController::class, 'categories'])->name('api.v1.lost-found.categories');
    Route::get('/lost-found/items/{publicId}', [LostFoundController::class, 'show'])
        ->whereUuid('publicId')->name('api.v1.lost-found.items.show');
    Route::get('/lost-found/items', [LostFoundController::class, 'index'])->name('api.v1.lost-found.items.index');
    Route::get('/events/categories', [PublicEventController::class, 'categories'])->name('api.v1.events.categories');
    Route::get('/events/{publicId}/poster', [PublicEventController::class, 'poster'])
        ->whereUuid('publicId')->name('api.v1.events.poster');
    Route::get('/events/{publicId}', [PublicEventController::class, 'show'])
        ->whereUuid('publicId')->name('api.v1.events.show');
    Route::get('/events', [PublicEventController::class, 'index'])->name('api.v1.events.index');
    Route::middleware(['auth:sanctum', 'account.active', 'role:student,lecturer'])->group(function (): void {
        Route::prefix('assistant')->name('api.v1.assistant.')
            ->middleware(['throttle:campus-intent', MobileAssistantSession::class])->group(function (): void {
                Route::post('/ask', [CampusAssistantController::class, 'ask'])->name('ask');
                Route::post('/revoke', [CampusAssistantController::class, 'revoke'])->name('revoke');
                Route::post('/confirm', [CampusAssistantController::class, 'confirm'])->name('confirm');
                Route::delete('/conversation', [CampusAssistantController::class, 'reset'])->name('reset');
            });
        Route::get('/lost-found/my/items', [LostFoundController::class, 'myItems'])->name('api.v1.lost-found.my-items.index');
        Route::post('/lost-found/my/items', [LostFoundController::class, 'storeItem'])
            ->middleware('throttle:5,1')->name('api.v1.lost-found.my-items.store');
        Route::get('/lost-found/my/items/{publicId}', [LostFoundController::class, 'showMyItem'])
            ->whereUuid('publicId')->name('api.v1.lost-found.my-items.show');
        Route::get('/lost-found/my/items/{publicId}/photo', [LostFoundController::class, 'myItemPhoto'])
            ->whereUuid('publicId')->name('api.v1.lost-found.my-items.photo');
        Route::get('/lost-found/my/claims', [LostFoundController::class, 'myClaims'])->name('api.v1.lost-found.my-claims.index');
        Route::post('/lost-found/items/{publicId}/claims', [LostFoundController::class, 'storeClaim'])
            ->whereUuid('publicId')->middleware('throttle:5,1')->name('api.v1.lost-found.claims.store');
        Route::get('/lost-found/my/claims/{publicId}', [LostFoundController::class, 'showMyClaim'])
            ->whereUuid('publicId')->name('api.v1.lost-found.my-claims.show');
        Route::get('/lost-found/my/claims/{publicId}/evidence', [LostFoundController::class, 'myClaimEvidence'])
            ->whereUuid('publicId')->name('api.v1.lost-found.my-claims.evidence');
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

Route::middleware(RequireEventManagement::class)->controller(EventWorkflowController::class)->prefix('v1')->middleware(['auth:sanctum', 'account.active', 'role:student'])->name('api.v1.agenda.')->group(function () {
    Route::get('/events/{uuid}/my-registration', 'mine')->name('mine');
    Route::get('/me/event-registrations', 'registrations')->name('registrations');
    Route::get('/me/event-registrations/{uuid}', 'registration')->name('registration');
    Route::post('/events/{uuid}/registrations', 'change')->middleware('throttle:10,1,agenda-register-')->name('register');
    Route::post('/me/event-registrations/{uuid}/cancel', 'change')->middleware('throttle:10,1,agenda-cancel-')->name('cancel');
});

Route::prefix('v1/profile')->middleware(['auth:sanctum', 'account.active', 'role:student'])
    ->controller(ProfileController::class)->group(function (): void {
        Route::get('/', 'show')->middleware('throttle:60,1,profile-read');
        Route::patch('/contact', 'contact')->middleware('throttle:6,1,profile-contact');
        Route::get('/photo', 'photo')->middleware('throttle:60,1,profile-image');
        Route::post('/photo', 'upload')->middleware('throttle:8,1,profile-photo');
        Route::delete('/photo', 'remove')->middleware('throttle:8,1,profile-remove');
        Route::put('/password', 'password')->middleware('throttle:student-password');
    });
