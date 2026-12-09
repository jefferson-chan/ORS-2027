<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrsRecordController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/', [OrsRecordController::class, 'index'])->name('ors.index');
    Route::post('/ors', [OrsRecordController::class, 'store'])->name('ors.store');
});
