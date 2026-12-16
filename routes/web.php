<?php

use App\Http\Controllers\Auth\SesiController;
use App\Http\Controllers\CavetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenCavetController;
use App\Http\Controllers\DokumenPengajuanController;
use App\Http\Controllers\PenetapanController;
use App\Http\Controllers\PenetapanPengajuanController;
use App\Http\Controllers\PengajuanAhliWarisController;
use App\Http\Controllers\VerifikasiAkhirController;
use App\Http\Controllers\VerifikasiCavetController;
use App\Http\Controllers\VerifikasiPengajuanController;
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
        // Ahli waris Cavet Anumerta (FR-025).
        Route::post('/cavet/{cavet}/ahli-waris', [CavetController::class, 'tambahAhliWaris'])->name('cavet.ahli-waris.store');
        Route::delete('/cavet/{cavet}/ahli-waris/{ahliWaris}', [CavetController::class, 'hapusAhliWaris'])
            ->whereNumber(['cavet', 'ahliWaris'])->name('cavet.ahli-waris.destroy');
    });

    // Verifikasi berkas berjenjang TP-II dan TP-I. Transisi yang sah diperiksa di CavetService.
    Route::middleware('peran:TP2,TP1')->prefix('verifikasi')->name('verifikasi.')->where(['cavet' => '[0-9]+'])
        ->controller(VerifikasiCavetController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{cavet}', 'show')->name('show');
            Route::post('/{cavet}/teruskan', 'teruskan')->name('teruskan');
            Route::post('/{cavet}/tolak', 'tolak')->name('tolak');
        });

    // Verifikasi akhir dan penetapan hanya Admin Pusat (BR-05).
    Route::middleware('peran:PUSAT')->where(['cavet' => '[0-9]+'])->group(function () {
        Route::get('/verifikasi-akhir', [VerifikasiAkhirController::class, 'index'])->name('verifikasi-akhir.index');
        Route::get('/verifikasi-akhir/{cavet}', [VerifikasiAkhirController::class, 'show'])->name('verifikasi-akhir.show');
        Route::post('/verifikasi-akhir/{cavet}', [VerifikasiAkhirController::class, 'selesai'])->name('verifikasi-akhir.selesai');

        Route::get('/penetapan', [PenetapanController::class, 'index'])->name('penetapan.index');
        Route::get('/penetapan/{cavet}', [PenetapanController::class, 'show'])->name('penetapan.show');
        Route::post('/penetapan/{cavet}', [PenetapanController::class, 'store'])->name('penetapan.store');
    });

    // Data veteran baca saja untuk semua peran dalam cakupannya (BR-20). Tidak ada rute hapus.
    Route::get('/veteran', [VeteranController::class, 'index'])->name('veteran.index');
    // Ekspor CSV, Excel, dan halaman cetak (PDF lewat browser) mengikuti filter daftar dan cakupan satuan pengguna.
    Route::get('/veteran/ekspor', [VeteranController::class, 'ekspor'])->name('veteran.ekspor');
    Route::get('/veteran/ekspor-excel', [VeteranController::class, 'eksporExcel'])->name('veteran.ekspor-excel');
    Route::get('/veteran/cetak', [VeteranController::class, 'cetak'])->name('veteran.cetak');
    Route::get('/veteran/{veteran}', [VeteranController::class, 'show'])->whereNumber('veteran')->name('veteran.show');
    // Satu-satunya isian veteran yang dapat diubah: KEP Menhan oleh Admin Pusat (FR-026, BR-20).
    Route::put('/veteran/{veteran}/kep', [VeteranController::class, 'catatKep'])->whereNumber('veteran')
        ->middleware('peran:PUSAT')->name('veteran.kep');

    // Pengajuan ahli waris (UC-13 sampai UC-15). Pola sama dengan cavet. Transisi diperiksa di PengajuanAhliWarisService.
    Route::prefix('ahli-waris')->name('ahli-waris.')->where(['pengajuan' => '[0-9]+', 'detail' => '[0-9]+', 'dokumen' => '[0-9]+'])
        ->group(function () {
            Route::middleware('peran:TP2')->group(function () {
                Route::get('/ajukan', [PengajuanAhliWarisController::class, 'create'])->name('create');
                Route::post('/', [PengajuanAhliWarisController::class, 'store'])->name('store');
                Route::put('/{pengajuan}', [PengajuanAhliWarisController::class, 'update'])->name('update');
                Route::post('/{pengajuan}/ahli-waris', [PengajuanAhliWarisController::class, 'tambahAhliWaris'])->name('pewaris.store');
                Route::delete('/{pengajuan}/ahli-waris/{detail}', [PengajuanAhliWarisController::class, 'hapusAhliWaris'])->name('pewaris.destroy');
                Route::post('/{pengajuan}/dokumen', [DokumenPengajuanController::class, 'store'])->name('dokumen.store');
            });

            Route::middleware('peran:TP2,TP1')->prefix('verifikasi')->name('verifikasi.')
                ->controller(VerifikasiPengajuanController::class)->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/{pengajuan}/teruskan', 'teruskan')->name('teruskan');
                    Route::post('/{pengajuan}/tolak', 'tolak')->name('tolak');
                });

            // Hasil sidang Pusat untuk pengajuan ahli waris (BR-22).
            Route::middleware('peran:PUSAT')->prefix('penetapan')->name('penetapan.')->group(function () {
                Route::get('/', [PenetapanPengajuanController::class, 'index'])->name('index');
                Route::post('/{pengajuan}', [PenetapanPengajuanController::class, 'store'])->name('store');
            });

            // Detail dan unduh dokumen untuk semua peran dalam cakupannya.
            Route::get('/{pengajuan}', [PengajuanAhliWarisController::class, 'show'])->name('show');
            Route::get('/{pengajuan}/dokumen/{dokumen}', [DokumenPengajuanController::class, 'show'])->name('dokumen.unduh');
        });

    Route::get('/cavet/{cavet}', [CavetController::class, 'show'])->whereNumber('cavet')->name('cavet.show');
    Route::get('/cavet/{cavet}/dokumen/{dokumen}', [DokumenCavetController::class, 'show'])
        ->whereNumber(['cavet', 'dokumen'])
        ->name('cavet.dokumen.unduh');
});

// Theme Guide (alat pengembang di luar PRD) hanya terdaftar di lingkungan lokal.
if (app()->environment('local')) {
    require __DIR__.'/theme-guide.php';
}
