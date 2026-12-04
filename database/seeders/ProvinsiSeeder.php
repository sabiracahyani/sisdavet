<?php

namespace Database\Seeders;

use App\Models\Provinsi;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Membaca data/npv_wilayah.csv (Tabel NPV Wilayah Kodam dari Pusvet).
 * Kode disimpan apa adanya sebagai teks agar nol di depan tidak hilang.
 * Kode tidak dikoreksi meskipun ada yang dipakai bersama beberapa provinsi.
 * [Perlu Validasi Pusvet]
 */
// TODO validasi: Q-17
class ProvinsiSeeder extends Seeder
{
    public function run(): void
    {
        $berkas = base_path('data/npv_wilayah.csv');
        $isi = file_get_contents($berkas);

        if ($isi === false) {
            throw new RuntimeException("Berkas {$berkas} tidak dapat dibaca.");
        }

        // Buang BOM UTF-8 di awal berkas.
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);

        $baris = preg_split('/\r\n|\n|\r/', trim($isi));
        $kepala = str_getcsv(array_shift($baris));

        foreach ($baris as $teks) {
            if (trim($teks) === '') {
                continue;
            }

            $data = array_combine($kepala, str_getcsv($teks));

            // Tiga baris "SEMUA PROVINSI" (TNI-AD, TNI-AL, TNI-AU) bukan provinsi.
            if (trim($data['provinsi']) === 'SEMUA PROVINSI') {
                continue;
            }

            Provinsi::updateOrCreate(
                ['nama' => trim($data['provinsi'])],
                ['kode_npv' => trim($data['kode_npv'])],
            );
        }
    }
}
