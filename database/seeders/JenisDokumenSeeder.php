<?php

namespace Database\Seeders;

use App\Enums\PeruntukanDokumen;
use App\Models\JenisDokumen;
use Illuminate\Database\Seeder;

/**
 * Daftar dokumen sesuai Appendix D PRD (materi Direktorat Veteran Kemhan).
 * Fotokopi piagam saksi dan FV-3 ditandai tidak wajib karena tidak berlaku untuk Cavet Perdamaian.
 * Pengecualian itu dicek TP-II pada checklist, bukan di seeder.
 * FV-7 dan dokumen ahli waris [Perlu Validasi Pusvet].
 */
// TODO validasi: Q-13
class JenisDokumenSeeder extends Seeder
{
    public function run(): void
    {
        $cavet = PeruntukanDokumen::CAVET;
        $ahliWaris = PeruntukanDokumen::AHLI_WARIS;

        $daftar = [
            // Cavet wajib.
            ['nama' => 'FV-1', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'FV-2', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'FV-3', 'peruntukan' => $cavet, 'wajib' => false],
            ['nama' => 'Fotokopi piagam saksi', 'peruntukan' => $cavet, 'wajib' => false],
            ['nama' => 'Fotokopi surat perintah', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'SKCK', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'Fotokopi KTP', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'Fotokopi KK', 'peruntukan' => $cavet, 'wajib' => true],
            ['nama' => 'Pas foto 4x6 (3 lembar)', 'peruntukan' => $cavet, 'wajib' => true],
            // Cavet tidak wajib.
            ['nama' => 'FV-4', 'peruntukan' => $cavet, 'wajib' => false],
            ['nama' => 'Fotokopi tanda anggota kesatuan', 'peruntukan' => $cavet, 'wajib' => false],
            ['nama' => 'Fotokopi piagam Tahor jenis bintang', 'peruntukan' => $cavet, 'wajib' => false],
            ['nama' => 'Fotokopi piagam Satyalencana GOM', 'peruntukan' => $cavet, 'wajib' => false],
            // Diunggah TP-I saat meneruskan ke Pusat. TODO validasi: Q-14
            ['nama' => 'FV-7', 'peruntukan' => $cavet, 'wajib' => false],
            // Ahli waris. Status wajib belum ditentukan di PRD, sementara dianggap wajib. [Perlu Validasi Pusvet] TODO validasi: Q-19
            ['nama' => 'Surat kematian', 'peruntukan' => $ahliWaris, 'wajib' => true],
            ['nama' => 'KK', 'peruntukan' => $ahliWaris, 'wajib' => true],
            ['nama' => 'KEP veteran', 'peruntukan' => $ahliWaris, 'wajib' => true],
            ['nama' => 'Dokumen Tundayatu', 'peruntukan' => $ahliWaris, 'wajib' => true],
        ];

        foreach ($daftar as $dokumen) {
            JenisDokumen::updateOrCreate(
                ['nama' => $dokumen['nama'], 'peruntukan' => $dokumen['peruntukan']],
                ['wajib' => $dokumen['wajib']],
            );
        }
    }
}
