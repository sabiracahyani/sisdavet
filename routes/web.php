<?php

use App\Http\Controllers\Auth\SesiController;
use App\Http\Controllers\CavetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenCavetController;
use App\Http\Controllers\PenetapanController;
use App\Http\Controllers\VerifikasiAkhirController;
use App\Http\Controllers\VerifikasiCavetController;
use App\Http\Controllers\VeteranController;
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

    // Data cavet. Daftar dan detail untuk semua peran dalam cakupannya.
    // Tambah, ubah, hapus, dan unggah hanya TP-II. Aturan status dan satuan diperiksa di CavetPolicy.
    Route::get('/cavet', [CavetController::class, 'index'])->name('cavet.index');

    Route::middleware('peran:TP2')->group(function () {
        Route::get('/cavet/tambah', [CavetController::class, 'create'])->name('cavet.create');
        Route::post('/cavet', [CavetController::class, 'store'])->name('cavet.store');
        Route::get('/cavet/{cavet}/ubah', [CavetController::class, 'edit'])->name('cavet.edit');
        Route::put('/cavet/{cavet}', [CavetController::class, 'update'])->name('cavet.update');
        Route::delete('/cavet/{cavet}', [CavetController::class, 'destroy'])->name('cavet.destroy');
        Route::post('/cavet/{cavet}/dokumen', [DokumenCavetController::class, 'store'])->name('cavet.dokumen.store');
    });

    // Verifikasi berkas berjenjang TP-II dan TP-I. Transisi yang sah diperiksa di CavetService.
    Route::middleware('peran:TP2,TP1')->prefix('verifikasi')->name('verifikasi.')->where(['cavet' => '[0-9]+'])
        ->controller(VerifikasiCavetController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{cavet}', 'show')->name('show');
            Route::post('/{cavet}/teruskan', 'teruskan')->name('teruskan');
            Route::post('/{cavet}/kembalikan', 'kembalikan')->name('kembalikan');
            Route::post('/{cavet}/tolak', 'tolak')->name('tolak');
            Route::post('/{cavet}/ajukan-ulang', 'ajukanUlang')->name('ajukan-ulang');
        });

    // Verifikasi akhir dan penetapan hanya Admin Pusat. Pusat tidak mengembalikan berkas (BR-05).
    Route::middleware('peran:PUSAT')->where(['cavet' => '[0-9]+'])->group(function () {
        Route::get('/verifikasi-akhir', [VerifikasiAkhirController::class, 'index'])->name('verifikasi-akhir.index');
        Route::get('/verifikasi-akhir/{cavet}', [VerifikasiAkhirController::class, 'show'])->name('verifikasi-akhir.show');
        Route::post('/verifikasi-akhir/{cavet}', [VerifikasiAkhirController::class, 'selesai'])->name('verifikasi-akhir.selesai');

        Route::get('/penetapan', [PenetapanController::class, 'index'])->name('penetapan.index');
        Route::get('/penetapan/{cavet}', [PenetapanController::class, 'show'])->name('penetapan.show');
        Route::post('/penetapan/{cavet}', [PenetapanController::class, 'store'])->name('penetapan.store');
    });

    // Data veteran baca saja untuk semua peran dalam cakupannya (BR-20). Tidak ada rute ubah atau hapus.
    Route::get('/veteran', [VeteranController::class, 'index'])->name('veteran.index');
    Route::get('/veteran/{veteran}', [VeteranController::class, 'show'])->whereNumber('veteran')->name('veteran.show');

    Route::get('/cavet/{cavet}', [CavetController::class, 'show'])->whereNumber('cavet')->name('cavet.show');
    Route::get('/cavet/{cavet}/dokumen/{dokumen}', [DokumenCavetController::class, 'show'])
        ->whereNumber(['cavet', 'dokumen'])
        ->name('cavet.dokumen.unduh');
});
