<?php

namespace Database\Seeders;

use App\Enums\KodePeran;
use App\Enums\TingkatSatuan;
use App\Models\Peran;
use App\Models\Pengguna;
use App\Models\Provinsi;
use App\Models\Satuan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use RuntimeException;

/**
 * Data demo FIKTIF: satu Pusat, dua TP-I, dua TP-II di bawah tiap TP-I, dan tiga akun demo.
 * Nama satuan diberi akhiran "(contoh)". Struktur satuan [Perlu Validasi Pusvet] (Q-20, A-12).
 * Tidak boleh dijalankan di produksi karena kata sandinya tertulis di README publik.
 */
class DemoSeeder extends Seeder
{
    public const KATA_SANDI_DEMO = 'demo12345';

    public function run(): void
    {
        if (App::environment('production')) {
            throw new RuntimeException('DemoSeeder tidak boleh dijalankan di produksi.');
        }

        $pusat = Satuan::updateOrCreate(
            ['nama' => 'Pusat Veteran (contoh)'],
            ['tingkat' => TingkatSatuan::PUSAT, 'induk_id' => null, 'provinsi_id' => null],
        );

        // Provinsi dipilih dari data seeder, bukan dikarang.
        $susunan = [
            // Nama TP-II => kode tempat pendaftaran fiktif (FR-023).
            'JAWA BARAT' => ['TP-I Jawa Barat (contoh)', ['TP-II Bandung (contoh)' => 'BANDUNG', 'TP-II Bogor (contoh)' => 'BOGOR']],
            'JAWA TIMUR' => ['TP-I Jawa Timur (contoh)', ['TP-II Surabaya (contoh)' => 'SURABAYA', 'TP-II Malang (contoh)' => 'MALANG']],
        ];

        $tpSatu = [];
        $tpDua = [];

        foreach ($susunan as $namaProvinsi => [$namaTpSatu, $daftarTpDua]) {
            $provinsi = Provinsi::where('nama', $namaProvinsi)->firstOrFail();

            $induk = Satuan::updateOrCreate(
                ['nama' => $namaTpSatu],
                ['tingkat' => TingkatSatuan::TP1, 'induk_id' => $pusat->id, 'provinsi_id' => $provinsi->id],
            );
            $tpSatu[] = $induk;

            foreach ($daftarTpDua as $namaTpDua => $kodeTempat) {
                $tpDua[] = Satuan::updateOrCreate(
                    ['nama' => $namaTpDua],
                    ['tingkat' => TingkatSatuan::TP2, 'induk_id' => $induk->id, 'provinsi_id' => $provinsi->id, 'kode_pendaftaran' => $kodeTempat],
                );
            }
        }

        $akun = [
            ['username' => 'admin.pusat', 'nama' => 'Admin Pusat Demo', 'peran' => KodePeran::PUSAT, 'satuan' => $pusat],
            ['username' => 'operator.tp1', 'nama' => 'Operator TP-I Demo', 'peran' => KodePeran::TP1, 'satuan' => $tpSatu[0]],
            ['username' => 'operator.tp2', 'nama' => 'Operator TP-II Demo', 'peran' => KodePeran::TP2, 'satuan' => $tpDua[0]],
        ];

        foreach ($akun as $data) {
            $peran = Peran::where('kode', $data['peran']->value)->firstOrFail();

            Pengguna::updateOrCreate(
                ['username' => $data['username']],
                [
                    'nama' => $data['nama'],
                    'peran_id' => $peran->id,
                    'satuan_id' => $data['satuan']->id,
                    // Di-hash otomatis oleh cast "hashed" pada model Pengguna.
                    'password' => self::KATA_SANDI_DEMO,
                    'aktif' => true,
                ],
            );
        }
    }
}
