<?php

use App\Http\Controllers\Admin\HomeAnnouncementController;
use App\Http\Controllers\Admin\LookupSettingController;
use App\Http\Controllers\Admin\OrsChecklistController;
use App\Http\Controllers\Admin\UserApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrsRecordController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistration'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');
    Route::get('/reports', [DashboardController::class, 'report'])->name('reports.index');
    Route::get('/reports/export/{format}', [DashboardController::class, 'reportExport'])
        ->whereIn('format', ['csv', 'xlsx'])
        ->name('reports.export');
    Route::get('/ors', [OrsRecordController::class, 'index'])->name('ors.index');
    Route::get('/ors/{record}/print/{type?}', [OrsRecordController::class, 'print'])
        ->where('type', 'ors|single-ors|dv|checklist')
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

    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function (): void {
        Route::get('/users', [UserApprovalController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/approval', [UserApprovalController::class, 'update'])->name('users.update');
        Route::get('/checklists', [OrsChecklistController::class, 'index'])->name('checklists.index');
        Route::post('/checklists', [OrsChecklistController::class, 'store'])->name('checklists.store');
        Route::put('/checklists/{checklist}', [OrsChecklistController::class, 'update'])->name('checklists.update');
        Route::get('/settings', [LookupSettingController::class, 'index'])->name('settings.index');
        Route::put('/settings/announcement', [HomeAnnouncementController::class, 'update'])->name('announcement.update');
        Route::get('/settings/{category}/template', [LookupSettingController::class, 'template'])
            ->whereIn('category', ['office', 'rc', 'pap', 'uacs'])
            ->name('settings.template');
        Route::post('/settings/{category}/import', [LookupSettingController::class, 'import'])
            ->whereIn('category', ['office', 'rc', 'pap', 'uacs'])
            ->middleware('throttle:5,1')
            ->name('settings.import');
        Route::post('/settings', [LookupSettingController::class, 'store'])->name('settings.store');
        Route::put('/settings/{setting}', [LookupSettingController::class, 'update'])->name('settings.update');
        Route::delete('/settings/{setting}', [LookupSettingController::class, 'destroy'])->name('settings.destroy');
    });
});
