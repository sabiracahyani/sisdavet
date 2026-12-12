<?php

namespace App\Policies;

use App\Enums\KodePeran;
use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\Pengguna;
use App\Support\HariKerja;
use Carbon\CarbonInterface;

/**
 * Otorisasi data cavet (FR-002 sampai FR-008, BR-10, BR-11).
 * Ditemukan otomatis oleh Laravel karena nama kelasnya mengikuti model Cavet.
 */
class CavetPolicy
{
    public function viewAny(Pengguna $pengguna): bool
    {
        return true;
    }

    // Detail, dokumen, dan riwayat hanya untuk cavet dalam cakupan hierarki satuan.
    public function view(Pengguna $pengguna, Cavet $cavet): bool
    {
        $ids = $pengguna->satuanTerjangkauIds();

        return $ids === null || in_array($cavet->satuan_id, $ids, true);
    }

    public function create(Pengguna $pengguna): bool
    {
        return $pengguna->punyaPeran(KodePeran::TP2);
    }

    // Hanya TP-II satuan pendaftar, dan hanya selama DRAFT atau DIKEMBALIKAN (FR-004).
    // Cavet DIKEMBALIKAN hanya bisa diperbaiki dalam batas 14 hari kerja (FR-022, PRD 3.2). Temuan uji T-02.
    // Cavet DITOLAK baca saja. TODO validasi: Q-02 (BR-11)
    public function update(Pengguna $pengguna, Cavet $cavet): bool
    {
        return match ($cavet->status->kode) {
            KodeStatusCavet::DRAFT => $this->milikSatuanTp2($pengguna, $cavet),
            KodeStatusCavet::DIKEMBALIKAN => $this->milikSatuanTp2($pengguna, $cavet)
                && ! self::lewatBatasPerbaikan($cavet->riwayatTerakhir?->batas_perbaikan),
            default => false,
        };
    }

    // Batas tersimpan di riwayat pengembalian terakhir. Tanpa batas berarti tidak dibatasi.
    public static function lewatBatasPerbaikan(?CarbonInterface $batas): bool
    {
        return $batas !== null && HariKerja::lewatBatas($batas);
    }

    // Unggah dokumen mengikuti aturan ubah (FR-007).
    public function unggahDokumen(Pengguna $pengguna, Cavet $cavet): bool
    {
        return $this->update($pengguna, $cavet);
    }

    // Hapus hanya untuk DRAFT (BR-10). TODO validasi: Q-03
    public function delete(Pengguna $pengguna, Cavet $cavet): bool
    {
        return $this->milikSatuanTp2($pengguna, $cavet)
            && $cavet->status->kode === KodeStatusCavet::DRAFT;
    }

    /**
     * Membuka layar verifikasi: TP-II atau TP-I, dalam cakupan, dan status cavet ada di antreannya.
     * Transisi yang sah tetap diperiksa lagi di CavetService.
     */
    public function verifikasi(Pengguna $pengguna, Cavet $cavet): bool
    {
        return $this->view($pengguna, $cavet)
            && in_array($cavet->status->kode, self::statusAntrean($pengguna->kodePeran()), true);
    }

    /**
     * Status yang tampil di antrean verifikasi tiap peran (FR-009).
     * DIKEMBALIKAN ikut tampil agar ajukan ulang dan tolak lewat batas bisa dilakukan.
     *
     * @return KodeStatusCavet[]
     */
    public static function statusAntrean(KodePeran $peran): array
    {
        return match ($peran) {
            KodePeran::TP2 => [KodeStatusCavet::DRAFT, KodeStatusCavet::DIKEMBALIKAN],
            KodePeran::TP1 => [KodeStatusCavet::DIAJUKAN_KE_TP1, KodeStatusCavet::DIKEMBALIKAN],
            KodePeran::PUSAT => [],
        };
    }

    // Verifikasi akhir Pusat untuk cavet DITERUSKAN_KE_PUSAT (FR-012).
    public function verifikasiAkhir(Pengguna $pengguna, Cavet $cavet): bool
    {
        return $pengguna->punyaPeran(KodePeran::PUSAT)
            && $cavet->status->kode === KodeStatusCavet::DITERUSKAN_KE_PUSAT;
    }

    // Pencatatan hasil sidang untuk cavet MENUNGGU_PENETAPAN (FR-013).
    public function tetapkan(Pengguna $pengguna, Cavet $cavet): bool
    {
        return $pengguna->punyaPeran(KodePeran::PUSAT)
            && $cavet->status->kode === KodeStatusCavet::MENUNGGU_PENETAPAN;
    }

    // Alasan TMS hanya untuk Admin Pusat (BR-06, NFR-S4).
    public function lihatAlasanTms(Pengguna $pengguna): bool
    {
        return $pengguna->punyaPeran(KodePeran::PUSAT);
    }

    private function milikSatuanTp2(Pengguna $pengguna, Cavet $cavet): bool
    {
        return $pengguna->punyaPeran(KodePeran::TP2) && $cavet->satuan_id === $pengguna->satuan_id;
    }
}
