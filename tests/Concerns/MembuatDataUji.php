<?php

namespace Tests\Concerns;

use App\Enums\JenisKelamin;
use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\Golongan;
use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Provinsi;
use App\Models\Satuan;
use App\Models\StatusCavet;
use App\Models\Veteran;

/**
 * Pembuat data uji fiktif. Baris dibuat langsung tanpa logika proses,
 * hanya untuk menguji pembatasan akses dan tampilan.
 */
trait MembuatDataUji
{
    protected function pengguna(string $username): Pengguna
    {
        return Pengguna::where('username', $username)->firstOrFail();
    }

    protected function satuan(string $nama): Satuan
    {
        return Satuan::where('nama', $nama)->firstOrFail();
    }

    protected function buatCavetUji(Satuan $satuan, string $nik, KodeStatusCavet $status = KodeStatusCavet::DRAFT): Cavet
    {
        return Cavet::create([
            'satuan_id' => $satuan->id,
            'kategori_id' => Kategori::where('kode', 'UMUM')->value('id'),
            'provinsi_id' => $satuan->provinsi_id ?? Provinsi::value('id'),
            'status_cavet_id' => StatusCavet::where('kode', $status->value)->value('id'),
            'nik' => $nik,
            'nama' => 'Cavet Fiktif '.substr($nik, -4),
            'tempat_lahir' => 'Kota Contoh',
            'tanggal_lahir' => '1950-01-01',
            'jenis_kelamin' => JenisKelamin::L,
            'alamat' => 'Alamat fiktif',
        ]);
    }

    protected function buatVeteranUji(Satuan $satuan, string $nik, string $npv): Veteran
    {
        $cavet = $this->buatCavetUji($satuan, $nik, KodeStatusCavet::MS);

        return Veteran::create([
            'cavet_id' => $cavet->id,
            'golongan_id' => Golongan::value('id'),
            'npv' => $npv,
            'hidup' => true,
        ]);
    }
}
