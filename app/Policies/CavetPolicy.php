<?php

namespace App\Policies;

use App\Enums\KodePeran;
use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\Pengguna;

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
    // Cavet DITOLAK baca saja. TODO validasi: Q-02 (BR-11)
    public function update(Pengguna $pengguna, Cavet $cavet): bool
    {
        return $this->milikSatuanTp2($pengguna, $cavet)
            && in_array($cavet->status->kode, [KodeStatusCavet::DRAFT, KodeStatusCavet::DIKEMBALIKAN], true);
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

    private function milikSatuanTp2(Pengguna $pengguna, Cavet $cavet): bool
    {
        return $pengguna->punyaPeran(KodePeran::TP2) && $cavet->satuan_id === $pengguna->satuan_id;
    }
}
