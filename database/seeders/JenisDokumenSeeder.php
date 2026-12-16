<?php

namespace Database\Seeders;

use App\Enums\PeruntukanDokumen;
use App\Models\JenisDokumen;
use Illuminate\Database\Seeder;

/**
 * Daftar dokumen sesuai blanko litring dan Pasal 6 Permenhan 10/2016 (Appendix D PRD 1.3).
 * Bagian A wajib untuk semua cavet, bagian B pendukung, bagian C khusus Cavet Anumerta.
 * Fotokopi piagam saksi dan FV-3 ditandai tidak wajib karena tidak berlaku untuk Cavet Perdamaian.
 * Dokumen bersyarat (gugur, kematian, SK pensiun) tidak wajib di sistem dan dicek TP-II pada checklist.
 */
class JenisDokumenSeeder extends Seeder
{
    public function run(): void
    {
        $cavet = PeruntukanDokumen::CAVET;
        $anumerta = PeruntukanDokumen::CAVET_ANUMERTA;
        $ahliWaris = PeruntukanDokumen::AHLI_WARIS;

        $daftar = [
            // Bagian A, wajib.
            ['nama' => 'FV-1', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'FV-2', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'FV-3', 'peruntukan' => $cavet, 'wajib' => false],
            ['nama' => 'Fotokopi piagam saksi', 'peruntukan' => $cavet, 'wajib' => false],
            ['nama' => 'Fotokopi surat perintah', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'SKCK', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'Fotokopi KTP', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'Fotokopi KK', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'Pas foto 4x6 (3 lembar)', 'peruntukan' => $cavet, 'wajib' => true],
            // Bagian B, pendukung.
            ['nama' => 'FV-4', 'peruntukan' => $cavet, 'wajib' => false],
            ['nama' => 'Fotokopi tanda anggota kesatuan', 'peruntukan' => $cavet, 'wajib' => false],
            ['nama' => 'Fotokopi piagam Tahor jenis bintang', 'peruntukan' => $cavet, 'wajib' => false],
            ['nama' => 'Fotokopi piagam Satyalencana GOM', 'peruntukan' => $cavet, 'wajib' => false],
            // Diunggah TP-I saat meneruskan ke Pusat. TODO validasi: Q-14
            ['nama' => JenisDokumen::NAMA_FV7, 'peruntukan' => $cavet, 'wajib' => false],
            // Wajib di aplikasi hanya bila NIK tidak cocok dengan tanggal lahir (FR-027).
            ['nama' => JenisDokumen::NAMA_DUKCAPIL, 'peruntukan' => $cavet, 'wajib' => false],
            // Bagian C, Cavet Anumerta (Pasal 6 ayat (3) huruf f sampai m).
            ['nama' => 'Fotokopi KTP ahli waris', 'peruntukan' => $anumerta, 'wajib' => true],
            ['nama' => 'Fotokopi surat nikah', 'peruntukan' => $anumerta, 'wajib' => true],
            ['nama' => 'Fotokopi KK ahli waris', 'peruntukan' => $anumerta, 'wajib' => true],
            ['nama' => 'Surat keterangan ahli waris dari kelurahan atau desa', 'peruntukan' => $anumerta, 'wajib' => true],
            ['nama' => 'Pas foto ahli waris 4x6 (4 lembar)', 'peruntukan' => $anumerta, 'wajib' => true],
            ['nama' => 'Surat keterangan gugur dari komandan satuan', 'peruntukan' => $anumerta, 'wajib' => false],
            ['nama' => 'Surat keterangan kematian dari kelurahan atau desa', 'peruntukan' => $anumerta, 'wajib' => false],
            ['nama' => 'Fotokopi SK pensiun warakawuri atau tunjangan yatim piatu', 'peruntukan' => $anumerta, 'wajib' => false],
            // Ahli waris veteran ber-NPV (keterangan Pusvet dan Pasal 14 ayat (2)).
            ['nama' => 'KEP atau piagam veteran', 'peruntukan' => $ahliWaris, 'wajib' => true],
            ['nama' => 'Surat kematian', 'peruntukan' => $ahliWaris, 'wajib' => true],
            ['nama' => 'KK', 'peruntukan' => $ahliWaris, 'wajib' => true],
            ['nama' => 'Surat nikah', 'peruntukan' => $ahliWaris, 'wajib' => true],
            ['nama' => 'Pas foto ahli waris', 'peruntukan' => $ahliWaris, 'wajib' => true],
        ];

        foreach ($daftar as $dokumen) {
            JenisDokumen::updateOrCreate(
                ['nama' => $dokumen['nama'], 'peruntukan' => $dokumen['peruntukan']],
                ['wajib' => $dokumen['wajib']],
            );
        }
    }
}
