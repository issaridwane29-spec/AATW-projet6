<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\QrImageController;
use App\Http\Controllers\QrManagementController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\ScanHistoryController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

$workspaceMiddleware = config('qrstudio.require_email_verification')
    ? ['auth', 'verified']
    : ['auth'];

Route::get('/', fn () => view('welcome'))->name('home');
Route::get('/q/{code_court}', [ScanController::class, 'redirect'])
    ->where('code_court', '[A-Za-z0-9_-]{1,20}')->name('qr.redirect');
Route::get('/qr/{code_court}/{format}', [QrImageController::class, 'telecharger'])
    ->middleware($workspaceMiddleware)->where('format', 'png|svg|pdf')->name('qr.image');

Route::middleware($workspaceMiddleware)->prefix('dashboard')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/stats/by-period', [StatsController::class, 'byPeriod']);
    Route::get('/stats/by-zone', [StatsController::class, 'byZone']);
    Route::get('/stats/summary', [StatsController::class, 'summary']);
    Route::get('/scans', [ScanHistoryController::class, 'index']);
    Route::get('/scans/export', [ExportController::class, 'export']);
    Route::get('/qr', [QrManagementController::class, 'index'])->name('qr.index');
    Route::get('/qr/create', [QrManagementController::class, 'create'])->name('qr.create');
    Route::post('/qr/preview', [QrManagementController::class, 'preview'])->middleware('throttle:30,1')->name('qr.preview');
    Route::post('/qr', [QrManagementController::class, 'store'])->name('qr.store');
    Route::get('/qr/{qr}/edit', [QrManagementController::class, 'edit'])->name('qr.edit');
    Route::put('/qr/{qr}', [QrManagementController::class, 'update'])->name('qr.update');
    Route::delete('/qr/{qr}', [QrManagementController::class, 'destroy'])->name('qr.destroy');
});

require __DIR__.'/auth.php';
