<?php

namespace App\Support;

use App\Enums\JenisKelamin;
use Carbon\CarbonInterface;

/**
 * Pemeriksaan NIK terhadap tanggal lahir (FR-027, BR-31).
 * Digit ke-7 sampai ke-12 NIK berpola DDMMYY. Untuk perempuan, DD ditambah 40.
 * Hasilnya hanya peringatan. NIK yang tidak cocok mewajibkan surat keterangan Dukcapil.
 */
class NikTanggalLahir
{
    /** Pola DDMMYY yang seharusnya ada di NIK untuk tanggal lahir dan jenis kelamin ini. */
    public static function polaSeharusnya(CarbonInterface $tanggalLahir, JenisKelamin $jenisKelamin): string
    {
        $hari = $tanggalLahir->day + ($jenisKelamin === JenisKelamin::P ? 40 : 0);

        return sprintf('%02d%02d%02d', $hari, $tanggalLahir->month, $tanggalLahir->year % 100);
    }

    public static function cocok(?string $nik, ?CarbonInterface $tanggalLahir, ?JenisKelamin $jenisKelamin): bool
    {
        // Data belum lengkap tidak dianggap tidak cocok. Kelengkapan diperiksa aturan lain.
        if ($nik === null || strlen($nik) !== 16 || $tanggalLahir === null || $jenisKelamin === null) {
            return true;
        }

        return substr($nik, 6, 6) === self::polaSeharusnya($tanggalLahir, $jenisKelamin);
    }

    /** Tanggal menurut NIK untuk pesan peringatan, misalnya "12-05-61". */
    public static function tanggalMenurutNik(string $nik): string
    {
        $hari = (int) substr($nik, 6, 2);
        if ($hari > 40) {
            $hari -= 40;
        }

        return sprintf('%02d-%s-%s', $hari, substr($nik, 8, 2), substr($nik, 10, 2));
    }
}
