<?php

namespace App\Support;

use App\Models\JenisVeteran;

/**
 * Golongan veteran dihitung dari predikat (jenis veteran) dan masa bakti (FR-024, BR-29).
 * Ambang mengikuti Pasal 4 Permenhan 10/2016. Ambang sengaja ditulis di satu tempat ini,
 * bukan di tabel, agar mudah dicocokkan dengan bunyi pasalnya.
 */
class Penggolongan
{
    /**
     * Masa bakti minimal (dalam bulan) per golongan, dari golongan tertinggi.
     * Trikora golongan E berlaku untuk masa bakti kurang dari 3 bulan, jadi minimalnya 0.
     */
    private const AMBANG = [
        'PKRI' => ['A' => 48, 'B' => 36, 'C' => 24, 'D' => 12, 'E' => 6],
        'TRIKORA' => ['A' => 18, 'B' => 12, 'C' => 6, 'D' => 3, 'E' => 0],
        'DWIKORA' => ['A' => 27, 'B' => 18, 'C' => 12, 'D' => 6, 'E' => 3],
        'SEROJA' => ['A' => 14, 'B' => 12, 'C' => 9, 'D' => 6, 'E' => 3],
    ];

    /**
     * Ambang untuk pratinjau golongan di form (app.js). Server tetap menghitung ulang saat menyimpan.
     *
     * @return array<string, array<string, int>>
     */
    public static function ambang(): array
    {
        return self::AMBANG;
    }

    /** Perdamaian dan semua Anumerta selalu golongan A (Pasal 4 ayat (3) dan (4)). */
    public static function selaluA(string $kodeJenis): bool
    {
        return ! array_key_exists($kodeJenis, self::AMBANG);
    }

    /** Masa bakti wajib diisi untuk semua predikat kecuali Anumerta (FR-003). */
    public static function butuhMasaBakti(string $kodeJenis): bool
    {
        return ! JenisVeteran::kodeAnumerta($kodeJenis);
    }

    public static function totalBulan(?int $tahun, ?int $bulan): ?int
    {
        if ($tahun === null && $bulan === null) {
            return null;
        }

        return (int) $tahun * 12 + (int) $bulan;
    }

    /**
     * Kode golongan (A sampai E), atau null bila masa bakti belum mencapai golongan terendah
     * atau masa bakti belum diisi untuk predikat yang membutuhkannya.
     */
    public static function kodeGolongan(string $kodeJenis, ?int $totalBulan): ?string
    {
        if (self::selaluA($kodeJenis)) {
            return 'A';
        }
        if ($totalBulan === null) {
            return null;
        }

        foreach (self::AMBANG[$kodeJenis] as $kode => $minimal) {
            if ($totalBulan >= $minimal) {
                return $kode;
            }
        }

        return null;
    }

    /** Teks batas terendah untuk pesan galat, misalnya "6 bulan". */
    public static function batasTerendah(string $kodeJenis): string
    {
        $minimal = self::AMBANG[$kodeJenis]['E'] ?? 0;

        return $minimal.' bulan';
    }
}
