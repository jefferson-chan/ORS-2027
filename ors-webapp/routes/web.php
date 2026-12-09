<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrsRecordController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/ors', [OrsRecordController::class, 'index'])->name('ors.index');
Route::post('/ors', [OrsRecordController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('ors.store');
Route::get('/ors/export', [OrsRecordController::class, 'export'])
    ->middleware('throttle:30,1')
    ->name('ors.export');
