<?php

namespace Database\Seeders;

use App\Models\Golongan;
use App\Models\JenisVeteran;
use Illuminate\Database\Seeder;

/**
 * Sepuluh jenis veteran sesuai pilihan predikat sistem Pusvet dan Pasal 2 sampai 4 Permenhan 10/2016 (BR-27).
 * PKRI dan tiga Pembela bergolongan A sampai E. Perdamaian dan kelima Anumerta hanya golongan A.
 * Ambang masa bakti tidak disimpan di tabel, tetapi di App\Support\Penggolongan (BR-29).
 */
class JenisVeteranSeeder extends Seeder
{
    public function run(): void
    {
        $bergolongan = [
            'PKRI' => 'Pejuang Kemerdekaan RI',
            'TRIKORA' => 'Pembela Trikora',
            'DWIKORA' => 'Pembela Dwikora',
            'SEROJA' => 'Pembela Seroja',
        ];

        foreach ($bergolongan as $kode => $nama) {
            $jenis = JenisVeteran::updateOrCreate(['kode' => $kode], ['nama' => $nama]);

            foreach (['A', 'B', 'C', 'D', 'E'] as $huruf) {
                Golongan::updateOrCreate(
                    ['jenis_veteran_id' => $jenis->id, 'kode' => $huruf],
                    ['nama' => "Golongan {$huruf}"],
                );
            }
        }

        $golonganA = [
            'PERDAMAIAN' => 'Perdamaian RI',
            'ANUMERTA_PKRI' => 'Anumerta PKRI',
            'ANUMERTA_TRIKORA' => 'Anumerta Trikora',
            'ANUMERTA_DWIKORA' => 'Anumerta Dwikora',
            'ANUMERTA_SEROJA' => 'Anumerta Seroja',
            'ANUMERTA_PERDAMAIAN' => 'Anumerta Perdamaian',
        ];

        foreach ($golonganA as $kode => $nama) {
            $jenis = JenisVeteran::updateOrCreate(['kode' => $kode], ['nama' => $nama]);
            Golongan::updateOrCreate(['jenis_veteran_id' => $jenis->id, 'kode' => 'A'], ['nama' => 'Golongan A']);
        }
    }
}
