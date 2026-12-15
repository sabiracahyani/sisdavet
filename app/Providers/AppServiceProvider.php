<?php

namespace App\Providers;

use App\Support\PenggunaAktifProvider;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Nama bulan dan hari pada tanggal tampil dalam bahasa Indonesia.
        Carbon::setLocale('id');

        // Guard web memakai PenggunaAktifProvider: cookie "Ingat saya" milik akun nonaktif ditolak.
        Auth::provider('pengguna_aktif', fn ($app, array $config) => new PenggunaAktifProvider($app['hash'], $config['model']));
    }
}
