<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrsRecordController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/ors', [OrsRecordController::class, 'index'])->name('ors.index');
Route::get('/ors/{record}/print/{type?}', [OrsRecordController::class, 'print'])
    ->where('type', 'ors|dv|checklist')
    ->name('ors.print');
Route::post('/ors', [OrsRecordController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('ors.store');
Route::get('/ors/gass', [OrsRecordController::class, 'gass'])->name('ors.gass');
Route::get('/ors/gass/template', [OrsRecordController::class, 'gassTemplate'])->name('ors.gass.template');
Route::post('/ors/gass', [OrsRecordController::class, 'importGass'])
    ->middleware('throttle:5,1')
    ->name('ors.gass.import');
Route::get('/ors/export', [OrsRecordController::class, 'export'])
    ->middleware('throttle:30,1')
    ->name('ors.export');
