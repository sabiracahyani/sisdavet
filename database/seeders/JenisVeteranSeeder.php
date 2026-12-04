<?php

namespace Database\Seeders;

use App\Models\Golongan;
use App\Models\JenisVeteran;
use Illuminate\Database\Seeder;

/**
 * Lima jenis veteran untuk dashboard (BR-19, BR-27) dan 21 golongan (PP 67/2014).
 * Pembela lainnya dan Anumerta tidak di-seed. [Perlu Validasi Pusvet]
 * PP 67/2014 telah diubah PP 23/2016 dan PP 31/2018, versi terbaru perlu dicek. [Perlu Validasi Pusvet]
 */
// TODO validasi: Q-18
class JenisVeteranSeeder extends Seeder
{
    public function run(): void
    {
        $jenisBergolongan = [
            'PKRI' => 'Pejuang Kemerdekaan RI',
            'TRIKORA' => 'Pembela Trikora',
            'DWIKORA' => 'Pembela Dwikora',
            'SEROJA' => 'Pembela Seroja',
        ];

        foreach ($jenisBergolongan as $kode => $nama) {
            $jenis = JenisVeteran::updateOrCreate(['kode' => $kode], ['nama' => $nama]);

            foreach (['A', 'B', 'C', 'D', 'E'] as $huruf) {
                Golongan::updateOrCreate(
                    ['jenis_veteran_id' => $jenis->id, 'kode' => $huruf],
                    ['nama' => "Golongan {$huruf}"],
                );
            }
        }

        // Perdamaian hanya satu golongan. Kode dan nama resmi belum ada. [Perlu Validasi Pusvet]
        $perdamaian = JenisVeteran::updateOrCreate(['kode' => 'PERDAMAIAN'], ['nama' => 'Perdamaian RI']);
        Golongan::updateOrCreate(
            ['jenis_veteran_id' => $perdamaian->id, 'kode' => 'TUNGGAL'],
            ['nama' => 'Golongan tunggal'],
        );
    }
}
