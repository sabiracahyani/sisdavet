<?php

use App\Http\Controllers\ThemeGuideController;
use Illuminate\Support\Facades\Route;

/*
 * Theme Guide: alat pengembang untuk mengubah token tampilan, di luar PRD.
 * Berkas ini hanya dimuat oleh routes/web.php saat APP_ENV=local, jadi di produksi rutenya tidak ada (404).
 * Tidak ada tautan di menu. Hanya Admin Pusat.
 */
Route::middleware(['auth', 'peran:PUSAT'])->prefix('theme-guide')->name('theme-guide.')
    ->controller(ThemeGuideController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'update')->name('update');
        Route::post('/bawaan', 'bawaan')->name('bawaan');
    });
