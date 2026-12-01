<?php

use App\Http\Controllers\ScanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/q/{code_court}', [ScanController::class, 'redirect'])
    ->where('code_court', '[A-Za-z0-9_-]{1,20}')
    ->name('qr.redirect');
Route::get('/qr/{code_court}/{format}', [\App\Http\Controllers\QrImageController::class, 'telecharger'])
    ->where('format', 'png|svg|pdf');