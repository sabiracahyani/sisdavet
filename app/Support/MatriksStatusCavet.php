<?php

namespace App\Support;

use App\Enums\KodePeran;
use App\Enums\KodeStatusCavet as S;

/**
 * Matriks alur status cavet, disalin dari PRD bagian "Matriks alur status".
 * Transisi yang tidak tercantum di sini ditolak oleh CavetService.
 * Syarat tiap transisi (catatan, centang, dokumen, batas waktu) diperiksa di CavetService.
 */
class MatriksStatusCavet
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
            'MENUNGGU_PENETAPAN' => [KodePeran::PUSAT],
        ],
        'MENUNGGU_PENETAPAN' => [
            'MS' => [KodePeran::PUSAT],
            'TMS' => [KodePeran::PUSAT],
        ],
    ];

    public static function boleh(S $asal, S $tujuan, KodePeran $peran): bool
    {
        return in_array($peran, self::MATRIKS[$asal->value][$tujuan->value] ?? [], true);
    }
}
