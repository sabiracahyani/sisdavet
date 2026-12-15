<?php

namespace App\Support;

use RuntimeException;

/**
 * Path SVG 38 provinsi untuk peta dashboard (FR-016).
 * Data dari resources/peta/provinsi-38.json (CC BY 4.0, lihat resources/peta/SUMBER.md).
 * Kunci tiap provinsi sama dengan kolom provinsi.nama, jadi pencocokan memakai nama, bukan kode_npv.
 */
class PetaProvinsi
{
    /**
     * Warna bertingkat dari --accent ke --primary (DESIGN.md bagian Dashboard). Ditulis sebagai hex karena
     * atribut fill SVG tidak membaca var(); samakan bila token di app.css diubah.
     */
    public const WARNA_KELAS = ['#F7ECEB', '#E0A096', '#B04A3C', '#660B05'];

    public const WARNA_NOL = '#FFFFFF';

    public const WARNA_DI_LUAR_CAKUPAN = '#F3F4F6';

    private static ?array $data = null;

    /** @return array{viewBox: string, provinsi: array<string, array{nama: string, d: string}>} */
    public static function data(): array
    {
        if (self::$data === null) {
            $isi = file_get_contents(resource_path('peta/provinsi-38.json'));

            if ($isi === false) {
                throw new RuntimeException('Berkas peta provinsi tidak dapat dibaca.');
            }

            self::$data = json_decode($isi, true, flags: JSON_THROW_ON_ERROR);
        }

        return self::$data;
    }

    /** Bentuk dan nama tampilan provinsi menurut provinsi.nama. Null bila tidak ada di berkas peta. */
    public static function untuk(string $namaProvinsi): ?array
    {
        return self::data()['provinsi'][$namaProvinsi] ?? null;
    }

    /**
     * Batas atas tiap kelas warna. Lebar kelas sama, paling banyak empat kelas.
     * Kelas terakhir berhenti di jumlah tertinggi agar legenda tidak menyebut angka yang tidak ada.
     * Contoh: maksimum 10 menghasilkan [3, 6, 9, 10], maksimum 3 menghasilkan [1, 2, 3].
     *
     * @return int[]
     */
    public static function ambang(int $maksimum): array
    {
        if ($maksimum <= 0) {
            return [];
        }

        $langkah = (int) ceil($maksimum / count(self::WARNA_KELAS));
        $ambang = [];

        for ($batas = $langkah; ; $batas += $langkah) {
            if ($batas >= $maksimum) {
                $ambang[] = $maksimum;

                return $ambang;
            }

            $ambang[] = $batas;
        }
    }

    /**
     * Warna isian untuk satu jumlah. Bila kelas kurang dari empat, warna diambil merata
     * dari ujung terang sampai ujung gelap agar kelas tertinggi selalu --primary.
     */
    public static function warna(int $jumlah, array $ambang): string
    {
        if ($jumlah <= 0 || $ambang === []) {
            return self::WARNA_NOL;
        }

        $kelas = count($ambang) - 1;

        foreach ($ambang as $i => $batas) {
            if ($jumlah <= $batas) {
                $kelas = $i;
                break;
            }
        }

        return self::WARNA_KELAS[self::indeksWarna($kelas, count($ambang))];
    }

    /**
     * Isi legenda: label rentang dan warnanya, diawali kelas nol.
     *
     * @return array<int, array{label: string, warna: string}>
     */
    public static function legenda(array $ambang): array
    {
        $legenda = [['label' => '0', 'warna' => self::WARNA_NOL]];
        $bawah = 1;

        foreach ($ambang as $i => $atas) {
            $legenda[] = [
                'label' => $bawah === $atas ? (string) $atas : "{$bawah} sampai {$atas}",
                'warna' => self::WARNA_KELAS[self::indeksWarna($i, count($ambang))],
            ];
            $bawah = $atas + 1;
        }

        return $legenda;
    }

    private static function indeksWarna(int $kelas, int $jumlahKelas): int
    {
        $terakhir = count(self::WARNA_KELAS) - 1;

        return $jumlahKelas <= 1 ? $terakhir : (int) round($kelas * $terakhir / ($jumlahKelas - 1));
    }
}
