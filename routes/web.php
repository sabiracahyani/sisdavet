<?php

use App\Http\Controllers\Auth\SesiController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Halaman awal diarahkan ke dashboard. Pengguna yang belum masuk diarahkan ke halaman masuk.
Route::redirect('/', '/dashboard');

// Tanpa rute registrasi dan lupa kata sandi (NFR-S6, A-13).
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [SesiController::class, 'create'])->name('login');
    Route::post('/masuk', [SesiController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [SesiController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
});
