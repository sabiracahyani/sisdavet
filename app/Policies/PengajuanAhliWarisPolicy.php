<?php

namespace App\Policies;

use App\Enums\KodePeran;
use App\Enums\KodeStatusPengajuan;
use App\Models\PengajuanAhliWaris;
use App\Models\Pengguna;
use App\Models\Veteran;

/**
 * Otorisasi pengajuan ahli waris (FR-018 sampai FR-020, BR-08, BR-21, BR-22).
 * Cakupan mengikuti satuan pendaftar cavet asal veteran.
 * Transisi status yang sah tetap diperiksa lagi di PengajuanAhliWarisService.
 */
class PengajuanAhliWarisPolicy
{
    public function view(Pengguna $pengguna, PengajuanAhliWaris $pengajuan): bool
    {
        $ids = $pengguna->satuanTerjangkauIds();

        return $ids === null || in_array($pengajuan->satuanPendaftarId(), $ids, true);
    }

    /**
     * Hanya TP-II, dan hanya untuk veteran yang didaftarkan satuannya (FR-018).
     * Pemanggilan: Gate::authorize('create', [PengajuanAhliWaris::class, $veteran]).
     */
    public function create(Pengguna $pengguna, ?Veteran $veteran = null): bool
    {
        if (! $pengguna->punyaPeran(KodePeran::TP2)) {
            return false;
        }

        return $veteran === null || $veteran->cavet->satuan_id === $pengguna->satuan_id;
    }

    // Ubah isian, ahli waris, dan dokumen hanya oleh TP-II satuan pendaftar selama DRAFT atau DIKEMBALIKAN.
    // DIKEMBALIKAN hanya bisa diperbaiki dalam batas 14 hari kerja (FR-019, FR-022). Temuan uji T-02.
    public function update(Pengguna $pengguna, PengajuanAhliWaris $pengajuan): bool
    {
        $statusBolehUbah = match ($pengajuan->status->kode) {
            KodeStatusPengajuan::DRAFT => true,
            KodeStatusPengajuan::DIKEMBALIKAN => ! CavetPolicy::lewatBatasPerbaikan($pengajuan->riwayatTerakhir?->batas_perbaikan),
            default => false,
        };

        return $statusBolehUbah
            && $pengguna->punyaPeran(KodePeran::TP2)
            && $pengajuan->satuanPendaftarId() === $pengguna->satuan_id;
    }

    // Panel keputusan verifikasi TP-II atau TP-I tampil bila status ada di antrean perannya.
    public function verifikasi(Pengguna $pengguna, PengajuanAhliWaris $pengajuan): bool
    {
        return ! $pengguna->punyaPeran(KodePeran::PUSAT)
            && $this->view($pengguna, $pengajuan)
            && in_array($pengajuan->status->kode, self::statusAntrean($pengguna->kodePeran()), true);
    }

    /**
     * Status di antrean verifikasi tiap peran, sama dengan pola cavet (FR-019).
     *
     * @return KodeStatusPengajuan[]
     */
    public static function statusAntrean(KodePeran $peran): array
    {
        return match ($peran) {
            KodePeran::TP2 => [KodeStatusPengajuan::DRAFT, KodeStatusPengajuan::DIKEMBALIKAN],
            KodePeran::TP1 => [KodeStatusPengajuan::DIAJUKAN_KE_TP1, KodeStatusPengajuan::DIKEMBALIKAN],
            KodePeran::PUSAT => [KodeStatusPengajuan::DITERUSKAN_KE_PUSAT],
        };
    }

    // Pencatatan hasil sidang oleh Admin Pusat untuk pengajuan DITERUSKAN_KE_PUSAT (FR-020).
    public function tetapkan(Pengguna $pengguna, PengajuanAhliWaris $pengajuan): bool
    {
        return $pengguna->punyaPeran(KodePeran::PUSAT)
            && $pengajuan->status->kode === KodeStatusPengajuan::DITERUSKAN_KE_PUSAT;
    }

    // Alasan penolakan Pusat hanya untuk Admin Pusat, mengikuti pola BR-06. TODO validasi: Q-19
    public function lihatAlasanPusat(Pengguna $pengguna): bool
    {
        return $pengguna->punyaPeran(KodePeran::PUSAT);
    }
}
