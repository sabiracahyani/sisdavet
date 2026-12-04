<?php

namespace Tests\Feature;

use App\Support\HariKerja;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// FR-022: batas 14 hari kerja, Senin sampai Jumat, libur nasional belum dihitung.
class HariKerjaTest extends TestCase
{
    public function test_empat_belas_hari_kerja_melewati_akhir_pekan(): void
    {
        // Jumat 4 Desember 2026 ke Kamis 24 Desember 2026.
        $this->assertSame('2026-12-24', HariKerja::tambah(Carbon::parse('2026-12-04'), 14)->toDateString());
        // Senin 7 Desember 2026 ke Jumat 25 Desember 2026.
        $this->assertSame('2026-12-25', HariKerja::tambah(Carbon::parse('2026-12-07'), 14)->toDateString());
        // Dikembalikan hari Sabtu dihitung mulai Senin.
        $this->assertSame('2026-12-24', HariKerja::tambah(Carbon::parse('2026-12-05'), 14)->toDateString());
        // Satu hari kerja setelah Jumat adalah Senin.
        $this->assertSame('2026-12-07', HariKerja::tambah(Carbon::parse('2026-12-04'), 1)->toDateString());
    }

    public function test_sisa_hari_kerja_dan_lewat_batas(): void
    {
        $batas = Carbon::parse('2026-12-24');

        $this->assertSame(14, HariKerja::sisa($batas, Carbon::parse('2026-12-04')));
        $this->assertSame(14, HariKerja::sisa($batas, Carbon::parse('2026-12-06')));
        $this->assertSame(5, HariKerja::sisa($batas, Carbon::parse('2026-12-17')));
        $this->assertSame(0, HariKerja::sisa($batas, Carbon::parse('2026-12-24')));
        $this->assertNull(HariKerja::sisa($batas, Carbon::parse('2026-12-25')));

        $this->assertFalse(HariKerja::lewatBatas($batas, Carbon::parse('2026-12-24')));
        $this->assertTrue(HariKerja::lewatBatas($batas, Carbon::parse('2026-12-25')));
    }
}
