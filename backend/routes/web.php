<?php

use App\Http\Controllers\Admin\AdminSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminSessionController::class, 'create'])->name('login');
    Route::post('/login', [AdminSessionController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
    Route::post('/logout', [AdminSessionController::class, 'destroy'])->middleware('auth:web')->name('logout');

    Route::middleware(['auth:web', 'admin.web'])->group(function (): void {
        Route::view('/', 'admin.dashboard')->name('dashboard');
    });
});
