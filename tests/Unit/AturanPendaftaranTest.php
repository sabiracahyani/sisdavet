<?php

namespace Tests\Unit;

use App\Enums\JenisKelamin;
use App\Support\NikTanggalLahir;
use App\Support\NomorPendaftaran;
use App\Support\Penggolongan;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Aturan murni tanpa basis data: golongan dari masa bakti (FR-024, BR-29),
 * susunan nomor pendaftaran (FR-023, BR-28), dan pemeriksaan NIK (FR-027, BR-31).
 */
class AturanPendaftaranTest extends TestCase
{
    /** Nilai batas setiap ambang Pasal 4 Permenhan 10/2016. */
    public static function kasusGolongan(): array
    {
        return [
            'PKRI 4 tahun A' => ['PKRI', 48, 'A'],
            'PKRI 47 bulan B' => ['PKRI', 47, 'B'],
            'PKRI 2 tahun C' => ['PKRI', 24, 'C'],
            'PKRI 1 tahun D' => ['PKRI', 12, 'D'],
            'PKRI 6 bulan E' => ['PKRI', 6, 'E'],
            'PKRI 5 bulan tidak bergolongan' => ['PKRI', 5, null],
            'Trikora 18 bulan A' => ['TRIKORA', 18, 'A'],
            'Trikora 12 bulan B' => ['TRIKORA', 12, 'B'],
            'Trikora 6 bulan C' => ['TRIKORA', 6, 'C'],
            'Trikora 3 bulan D' => ['TRIKORA', 3, 'D'],
            'Trikora 2 bulan E' => ['TRIKORA', 2, 'E'],
            'Trikora 0 bulan E' => ['TRIKORA', 0, 'E'],
            'Dwikora 27 bulan A' => ['DWIKORA', 27, 'A'],
            'Dwikora 26 bulan B' => ['DWIKORA', 26, 'B'],
            'Dwikora 12 bulan C' => ['DWIKORA', 12, 'C'],
            'Dwikora 3 bulan E' => ['DWIKORA', 3, 'E'],
            'Dwikora 2 bulan tidak bergolongan' => ['DWIKORA', 2, null],
            'Seroja 14 bulan A' => ['SEROJA', 14, 'A'],
            'Seroja 13 bulan B' => ['SEROJA', 13, 'B'],
            'Seroja 9 bulan C' => ['SEROJA', 9, 'C'],
            'Seroja 6 bulan D' => ['SEROJA', 6, 'D'],
            'Seroja 3 bulan E' => ['SEROJA', 3, 'E'],
            'Seroja 2 bulan tidak bergolongan' => ['SEROJA', 2, null],
            'Perdamaian selalu A' => ['PERDAMAIAN', 1, 'A'],
            'Anumerta selalu A tanpa masa bakti' => ['ANUMERTA_DWIKORA', null, 'A'],
            'PKRI tanpa masa bakti' => ['PKRI', null, null],
        ];
    }

    #[DataProvider('kasusGolongan')]
    public function test_golongan_dihitung_dari_masa_bakti(string $jenis, ?int $bulan, ?string $harapan): void
    {
        $this->assertSame($harapan, Penggolongan::kodeGolongan($jenis, $bulan));
    }

    public function test_masa_bakti_dihitung_dalam_bulan(): void
    {
        $this->assertSame(38, Penggolongan::totalBulan(3, 2));
        $this->assertSame(5, Penggolongan::totalBulan(null, 5));
        $this->assertNull(Penggolongan::totalBulan(null, null));
    }

    public function test_nomor_pendaftaran_mengikuti_format_piagam(): void
    {
        $this->assertSame('XXI/PMPP/8561/IV/2026', NomorPendaftaran::susun('21', 'PMPP', 8561, Carbon::parse('2026-04-10')));
        $this->assertSame('XXIV/POLDA-JABAR/010/III/2026', NomorPendaftaran::susun('24', 'POLDA-JABAR', 10, Carbon::parse('2026-03-01')));
        $this->assertSame('IX/BANDUNG/001/XII/2026', NomorPendaftaran::susun('09', 'BANDUNG', 1, Carbon::parse('2026-12-17')));
    }

    public function test_nik_dibandingkan_dengan_tanggal_lahir(): void
    {
        $lahir = Carbon::parse('1961-05-12');

        $this->assertTrue(NikTanggalLahir::cocok('3273011205610001', $lahir, JenisKelamin::L));
        // Perempuan: tanggal ditambah 40.
        $this->assertTrue(NikTanggalLahir::cocok('3273015205610001', $lahir, JenisKelamin::P));
        $this->assertFalse(NikTanggalLahir::cocok('3273011205610001', $lahir, JenisKelamin::P));
        $this->assertFalse(NikTanggalLahir::cocok('3273010101500001', $lahir, JenisKelamin::L));
        $this->assertSame('12-05-61', NikTanggalLahir::tanggalMenurutNik('3273015205610001'));
    }
}
