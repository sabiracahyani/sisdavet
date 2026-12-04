<?php

namespace Tests\Concerns;

use App\Enums\JenisKelamin;
use App\Enums\KodeStatusCavet;
use App\Enums\PeruntukanDokumen;
use App\Models\Cavet;
use App\Models\DokumenCavet;
use App\Models\Golongan;
use App\Models\JenisDokumen;
use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Provinsi;
use App\Models\RiwayatStatusCavet;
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

    /**
     * Lengkapi isian dan dokumen wajib agar cavet bisa diteruskan.
     * Baris dokumen dibuat langsung tanpa berkas fisik.
     */
    protected function lengkapiCavetUji(Cavet $cavet): Cavet
    {
        $cavet->update([
            'usul_golongan_id' => Golongan::value('id'),
            'riwayat_perjuangan' => 'Riwayat perjuangan fiktif untuk pengujian.',
        ]);

        JenisDokumen::where('peruntukan', PeruntukanDokumen::CAVET)->where('wajib', true)->pluck('id')
            ->each(fn ($idJenis) => DokumenCavet::create([
                'cavet_id' => $cavet->id,
                'jenis_dokumen_id' => $idJenis,
                'nama_file' => 'fiktif.pdf',
                'path' => "cavet/{$cavet->id}/fiktif-{$idJenis}.pdf",
                'mime_type' => 'application/pdf',
                'ukuran' => 1024,
            ]));

        return $cavet;
    }

    /**
     * Ubah cavet menjadi DIKEMBALIKAN dengan baris riwayat dan batas perbaikan tertentu.
     */
    protected function jadikanDikembalikan(Cavet $cavet, string $batas, Pengguna $pelaku): Cavet
    {
        $asal = $cavet->status_cavet_id;
        $tujuan = StatusCavet::idDari(KodeStatusCavet::DIKEMBALIKAN);
        $cavet->update(['status_cavet_id' => $tujuan]);

        RiwayatStatusCavet::create([
            'cavet_id' => $cavet->id,
            'status_asal_id' => $asal,
            'status_tujuan_id' => $tujuan,
            'pengguna_id' => $pelaku->id,
            'catatan' => 'Catatan pengembalian fiktif.',
            'batas_perbaikan' => $batas,
        ]);

        return $cavet->fresh();
    }

    /**
     * Salin akun demo ke satuan lain, untuk menguji akses di luar cakupan.
     */
    protected function penggunaDiSatuan(string $usernameAsal, string $namaSatuan): Pengguna
    {
        $salinan = $this->pengguna($usernameAsal)->replicate();
        $salinan->username = $usernameAsal.'.'.str($namaSatuan)->slug();
        $salinan->satuan_id = $this->satuan($namaSatuan)->id;
        $salinan->save();

        return $salinan->fresh();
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
