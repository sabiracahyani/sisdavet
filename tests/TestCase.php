<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // Pengaman: pengujian menghapus seluruh tabel (RefreshDatabase).
        // Pemeriksaan ini harus jalan sebelum parent::setUp, karena migrasi ulang terjadi di sana.
        $this->pastikanDatabaseUjiTerpisah();

        parent::setUp();
    }

    private function pastikanDatabaseUjiTerpisah(): void
    {
        $akar = dirname(__DIR__);
        $berkasUji = $akar.'/.env.testing';

        if (! is_file($berkasUji)) {
            $this->fail(
                'Berkas .env.testing belum ada. Salin .env.testing.example menjadi .env.testing '
                .'dan isi dengan database Neon khusus pengujian.'
            );
        }

        $uji = $this->bacaKoneksi($berkasUji);
        $utama = is_file($akar.'/.env') ? $this->bacaKoneksi($akar.'/.env') : null;

        if ($utama !== null && $uji === $utama) {
            $this->fail(
                'Database di .env.testing sama dengan .env. Pengujian dihentikan agar data utama tidak terhapus.'
            );
        }
    }

    /** Mengambil host dan nama database dari berkas env tanpa memuat aplikasi. */
    private function bacaKoneksi(string $berkas): string
    {
        $nilai = ['DB_HOST' => '', 'DB_DATABASE' => ''];

        foreach (file($berkas, FILE_IGNORE_NEW_LINES) as $baris) {
            if (preg_match('/^\s*(DB_HOST|DB_DATABASE)\s*=\s*"?([^"#\s]*)"?/', $baris, $cocok)) {
                $nilai[$cocok[1]] = $cocok[2];
            }
        }

        return strtolower($nilai['DB_HOST'].'/'.$nilai['DB_DATABASE']);
    }
}
