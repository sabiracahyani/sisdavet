<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

/**
 * Kategori pemohon dan awalan NPV sesuai keterangan Pusvet di PRD (BR-14, BR-15).
 * CSV wilayah memuat nilai berbeda untuk TNI (AD 22, AL 23, AU 24) dan tidak memuat Polri.
 * Sementara memakai nilai PRD. [Perlu Validasi Pusvet]
 */
// TODO validasi: Q-17
class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['kode' => 'AD', 'awalan_npv' => '21', 'nama' => 'TNI Angkatan Darat'],
            ['kode' => 'AL', 'awalan_npv' => '22', 'nama' => 'TNI Angkatan Laut'],
            ['kode' => 'AU', 'awalan_npv' => '23', 'nama' => 'TNI Angkatan Udara'],
            ['kode' => 'POLRI', 'awalan_npv' => '24', 'nama' => 'Polri'],
            // PNS dan Umum tanpa awalan. Awalan diambil dari provinsi.kode_npv domisili (BR-15, versi 1.3).
            ['kode' => 'PNS', 'awalan_npv' => null, 'nama' => 'Pegawai Negeri Sipil'],
            ['kode' => 'UMUM', 'awalan_npv' => null, 'nama' => 'Umum'],
        ];

        foreach ($daftar as $kategori) {
            Kategori::updateOrCreate(['kode' => $kategori['kode']], $kategori);
        }
    }
}
