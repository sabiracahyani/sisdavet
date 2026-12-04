<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// FR-015, BR-08, BR-20.
class VeteranTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    public function test_daftar_veteran_mengikuti_cakupan_dan_pencarian_npv_atau_nik(): void
    {
        $this->buatVeteranUji($this->satuan('TP-II Bandung (contoh)'), '3273000000004001', '21000001');
        $this->buatVeteranUji($this->satuan('TP-II Bogor (contoh)'), '3201000000004002', '22000001');
        $this->buatVeteranUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000004003', '23000001');

        $this->actingAs($this->pengguna('operator.tp2'))->get(route('veteran.index'))->assertOk()
            ->assertSee('21.000.001')
            ->assertDontSee('22.000.001')
            ->assertDontSee('23.000.001');

        $this->actingAs($this->pengguna('operator.tp1'))->get(route('veteran.index'))
            ->assertSee('21.000.001')
            ->assertSee('22.000.001')
            ->assertDontSee('23.000.001');

        $pusat = $this->pengguna('admin.pusat');
        $this->actingAs($pusat)->get(route('veteran.index', ['cari' => '23.000.001']))
            ->assertSee('3578000000004003')
            ->assertDontSee('3273000000004001');
        $this->actingAs($pusat)->get(route('veteran.index', ['cari' => '3201000000004002']))
            ->assertSee('22.000.001')
            ->assertDontSee('21.000.001');
        $this->actingAs($pusat)->get(route('veteran.index', ['cari' => 'abc']))
            ->assertSee('Tidak ada veteran dengan NPV atau NIK "abc".', false);
    }

    public function test_detail_veteran_di_luar_cakupan_ditolak(): void
    {
        $surabaya = $this->buatVeteranUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000004011', '23000011');

        $this->actingAs($this->pengguna('operator.tp2'))->get(route('veteran.show', $surabaya))->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp1'))->get(route('veteran.show', $surabaya))->assertForbidden();
        $this->actingAs($this->pengguna('admin.pusat'))->get(route('veteran.show', $surabaya))->assertOk()
            ->assertSee('23.000.011')
            ->assertDontSee('Ubah')
            ->assertDontSee('Hapus');
    }

    public function test_tidak_ada_rute_ubah_atau_hapus_veteran(): void
    {
        $veteran = $this->buatVeteranUji($this->satuan('TP-II Bandung (contoh)'), '3273000000004021', '21000021');

        $namaRute = collect(Route::getRoutes()->getRoutesByName())->keys()->filter(fn ($n) => str_starts_with($n, 'veteran.'));
        $this->assertEqualsCanonicalizing(['veteran.index', 'veteran.show'], $namaRute->values()->all());

        $pusat = $this->pengguna('admin.pusat');
        $this->actingAs($pusat)->put("/veteran/{$veteran->id}", ['npv' => '99999999'])->assertStatus(405);
        $this->actingAs($pusat)->delete("/veteran/{$veteran->id}")->assertStatus(405);
        $this->assertSame('21000021', $veteran->fresh()->npv);
    }
}
