<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\NavigationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');

    Route::middleware(['auth:sanctum', 'account.active', 'role:student,lecturer'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::prefix('v1')->group(function (): void {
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
