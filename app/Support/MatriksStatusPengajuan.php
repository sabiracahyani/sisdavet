<?php

namespace App\Support;

use App\Enums\KodePeran;
use App\Enums\KodeStatusPengajuan as S;

/**
 * Matriks alur status pengajuan ahli waris, disalin dari PRD bagian "Matriks alur status".
 * Transisi yang tidak tercantum di sini ditolak oleh PengajuanAhliWarisService.
 * Pusat langsung mencatat hasil, tanpa status menunggu penetapan.
 */
// TODO validasi: Q-06 (daftar status final pengajuan)
class MatriksStatusPengajuan
{
    /** @var array<string, array<string, KodePeran[]>> asal => [tujuan => peran yang boleh] */
    private const MATRIKS = [
        'DRAFT' => [
            'DIAJUKAN_KE_TP1' => [KodePeran::TP2],
            'DIKEMBALIKAN' => [KodePeran::TP2], // TODO validasi: Q-16
            'DITOLAK' => [KodePeran::TP2],
        ],
        'DIAJUKAN_KE_TP1' => [
            'DITERUSKAN_KE_PUSAT' => [KodePeran::TP1],
            'DIKEMBALIKAN' => [KodePeran::TP1],
            'DITOLAK' => [KodePeran::TP1],
        ],
        'DIKEMBALIKAN' => [
            'DIAJUKAN_KE_TP1' => [KodePeran::TP2],
            'DITOLAK' => [KodePeran::TP2, KodePeran::TP1], // TODO validasi: Q-04
        ],
        'DITERUSKAN_KE_PUSAT' => [
            'DISETUJUI' => [KodePeran::PUSAT],
            'DITOLAK' => [KodePeran::PUSAT],
        ],
    ];

    public static function boleh(S $asal, S $tujuan, KodePeran $peran): bool
    {
        return in_array($peran, self::MATRIKS[$asal->value][$tujuan->value] ?? [], true);
    }

    /**
     * Status yang dihitung sebagai pengajuan aktif untuk BR-21.
     *
     * @return S[]
     */
    public static function statusAktif(): array
    {
        return [S::DRAFT, S::DIAJUKAN_KE_TP1, S::DIKEMBALIKAN, S::DITERUSKAN_KE_PUSAT];
    }
}
