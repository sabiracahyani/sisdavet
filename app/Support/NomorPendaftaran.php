<?php

namespace App\Support;

use App\Models\Cavet;
use Carbon\CarbonInterface;

/**
 * Nomor pendaftaran cavet (FR-023, BR-28): kode wilayah/kode tempat/nomor urut/bulan/tahun.
 * Contoh XXI/PMPP/8561/IV/2026. Kode wilayah dan bulan ditulis dalam angka Romawi.
 * Nomor urut diambil CavetService dengan mengunci baris satuan, kelas ini hanya menyusun teksnya.
 */
class NomorPendaftaran
{
    /** Panjang minimal nomor urut, sesuai contoh piagam (010). */
    private const PANJANG_URUT = 3;

    public static function susun(string $kodeWilayah, string $kodeTempat, int $urut, CarbonInterface $tanggal): string
    {
        return implode('/', [
            self::romawi((int) $kodeWilayah),
            $kodeTempat,
            str_pad((string) $urut, self::PANJANG_URUT, '0', STR_PAD_LEFT),
            self::romawi($tanggal->month),
            $tanggal->year,
        ]);
    }

    /**
     * Kode wilayah = awalan NPV (BR-15): dari kategori, atau dari provinsi domisili untuk Umum dan PNS.
     * Relasi kategori dan provinsi harus sudah dimuat atau dapat dimuat.
     */
    public static function untuk(Cavet $cavet, string $kodeTempat): string
    {
        $cavet->loadMissing('kategori', 'provinsi');
        $kodeWilayah = $cavet->kategori->awalan_npv ?? $cavet->provinsi->kode_npv;

        return self::susun($kodeWilayah, $kodeTempat, $cavet->nomor_urut_pendaftaran, $cavet->tanggal_pendaftaran);
    }

    public static function romawi(int $angka): string
    {
        $simbol = ['M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90,
            'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1];
        $hasil = '';

        foreach ($simbol as $huruf => $nilai) {
            while ($angka >= $nilai) {
                $hasil .= $huruf;
                $angka -= $nilai;
            }
        }

        return $hasil;
    }
}
