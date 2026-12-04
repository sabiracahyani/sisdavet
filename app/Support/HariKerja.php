<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Hitungan hari kerja untuk batas perbaikan 14 hari kerja (FR-022).
 * Hari kerja adalah Senin sampai Jumat. Libur nasional belum dihitung.
 */
// TODO validasi: hari libur nasional dan cuti bersama
class HariKerja
{
    /**
     * Tanggal setelah $jumlah hari kerja sejak $mulai. Hari $mulai sendiri tidak dihitung.
     * Contoh: dikembalikan Jumat 4 Desember 2026, 14 hari kerja jatuh pada Kamis 24 Desember 2026.
     */
    public static function tambah(CarbonInterface $mulai, int $jumlah): Carbon
    {
        $tanggal = Carbon::parse($mulai)->startOfDay();

        while ($jumlah > 0) {
            $tanggal->addDay();
            if ($tanggal->isWeekday()) {
                $jumlah--;
            }
        }

        return $tanggal;
    }

    /**
     * Sisa hari kerja dari $hariIni sampai $batas. Hari ini tidak dihitung, hari batas dihitung.
     * Hasil 0 berarti hari ini adalah batasnya. Hasil null berarti batas sudah terlampaui.
     */
    public static function sisa(CarbonInterface $batas, ?CarbonInterface $hariIni = null): ?int
    {
        $tanggal = Carbon::parse($hariIni ?? Carbon::today())->startOfDay();
        $batas = Carbon::parse($batas)->startOfDay();

        if ($tanggal->gt($batas)) {
            return null;
        }

        $sisa = 0;
        while ($tanggal->lt($batas)) {
            $tanggal->addDay();
            if ($tanggal->isWeekday()) {
                $sisa++;
            }
        }

        return $sisa;
    }

    public static function lewatBatas(CarbonInterface $batas, ?CarbonInterface $hariIni = null): bool
    {
        return self::sisa($batas, $hariIni) === null;
    }
}
