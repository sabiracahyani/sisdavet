<?php

namespace Tests\Feature;

use App\Models\Golongan;
use App\Models\Provinsi;
use App\Models\Veteran;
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
        // Rute ekspor hanya GET dan baca saja.
        $this->assertEqualsCanonicalizing(['veteran.index', 'veteran.show', 'veteran.ekspor'], $namaRute->values()->all());
        $this->assertSame(['GET', 'HEAD'], Route::getRoutes()->getByName('veteran.ekspor')->methods());

        $pusat = $this->pengguna('admin.pusat');
        $this->actingAs($pusat)->put("/veteran/{$veteran->id}", ['npv' => '99999999'])->assertStatus(405);
        $this->actingAs($pusat)->delete("/veteran/{$veteran->id}")->assertStatus(405);
        $this->assertSame('21000021', $veteran->fresh()->npv);
    }

    /** Ubah jenis (lewat golongan), provinsi domisili, dan status hidup veteran uji. */
    private function aturVeteran(Veteran $veteran, string $kodeJenis, string $namaProvinsi, bool $hidup = true): Veteran
    {
        $veteran->update([
            'golongan_id' => Golongan::whereHas('jenisVeteran', fn ($q) => $q->where('kode', $kodeJenis))->value('id'),
            'hidup' => $hidup,
            'tanggal_meninggal' => $hidup ? null : '2026-10-01',
        ]);
        $veteran->cavet->update(['provinsi_id' => Provinsi::where('nama', $namaProvinsi)->value('id')]);

        return $veteran->fresh();
    }

    /** Tiga veteran Bandung dengan jenis, domisili, dan status berbeda, ditambah satu veteran Surabaya di luar cakupan TP. */
    private function siapkanVeteranBerfilter(): void
    {
        $bandung = $this->satuan('TP-II Bandung (contoh)');
        $this->aturVeteran($this->buatVeteranUji($bandung, '3273000000004101', '21000101'), 'PKRI', 'JAWA BARAT');
        $this->aturVeteran($this->buatVeteranUji($bandung, '3273000000004102', '21000102'), 'SEROJA', 'JAWA TENGAH');
        $this->aturVeteran($this->buatVeteranUji($bandung, '3273000000004103', '21000103'), 'SEROJA', 'JAWA BARAT', hidup: false);
        $this->aturVeteran($this->buatVeteranUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000004104', '23000104'), 'SEROJA', 'BALI');
    }

    public function test_filter_jenis_provinsi_dan_status_hidup(): void
    {
        $this->siapkanVeteranBerfilter();
        $tp2 = $this->pengguna('operator.tp2');
        $jateng = Provinsi::where('nama', 'JAWA TENGAH')->value('id');

        $this->actingAs($tp2)->get(route('veteran.index', ['jenis' => 'SEROJA']))->assertOk()
            ->assertSee('21.000.102')->assertSee('21.000.103')
            ->assertDontSee('21.000.101')->assertDontSee('23.000.104');

        $this->actingAs($tp2)->get(route('veteran.index', ['provinsi' => $jateng]))
            ->assertSee('21.000.102')->assertDontSee('21.000.101')->assertDontSee('21.000.103');

        $this->actingAs($tp2)->get(route('veteran.index', ['jenis' => 'SEROJA', 'status' => 'meninggal']))
            ->assertSee('21.000.103')->assertDontSee('21.000.102')
            ->assertSee('1 veteran sesuai filter.');

        // Gabungan filter dengan pencarian NPV.
        $this->actingAs($tp2)->get(route('veteran.index', ['cari' => '21000102', 'status' => 'meninggal']))
            ->assertDontSee('21.000.102')
            ->assertSee('pada filter yang dipilih');

        // Nilai filter yang tidak dikenal diabaikan, bukan galat.
        $this->actingAs($tp2)->get(route('veteran.index', ['jenis' => 'LAINNYA', 'status' => 'x', 'provinsi' => 'abc']))->assertOk()
            ->assertSee('21.000.101')->assertSee('21.000.102')->assertSee('21.000.103');
    }

    public function test_pilihan_provinsi_hanya_dari_veteran_dalam_cakupan(): void
    {
        $this->siapkanVeteranBerfilter();

        // Bali hanya domisili veteran Surabaya, jadi tidak muncul sebagai pilihan untuk TP-II Bandung.
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('veteran.index'))
            ->assertSee('<option value="'.Provinsi::where('nama', 'JAWA TENGAH')->value('id').'"', false)
            ->assertDontSee('>BALI</option>', false);

        $this->actingAs($this->pengguna('admin.pusat'))->get(route('veteran.index'))
            ->assertSee('>BALI</option>', false);
    }

    public function test_ekspor_csv_mengikuti_cakupan_dan_filter(): void
    {
        $this->siapkanVeteranBerfilter();

        $respons = $this->actingAs($this->pengguna('operator.tp2'))->get(route('veteran.ekspor'));
        $respons->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=data-veteran-', $respons->headers->get('Content-Disposition'));

        $isi = $respons->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $baris = array_values(array_filter(explode("\n", trim(substr($isi, 3)))));
        $this->assertStringStartsWith('No;Nama;NPV;NIK;"Jenis veteran"', $baris[0]);
        $this->assertCount(4, $baris, 'Header ditambah tiga veteran Bandung.');
        // NIK dan NPV ditulis sebagai teks agar Excel tidak mengubah digitnya.
        $this->assertStringContainsString('"=""3273000000004101"""', $isi);
        $this->assertStringContainsString('"=""21.000.101"""', $isi);
        $this->assertStringNotContainsString('23.000.104', $isi);

        $isiFilter = $this->actingAs($this->pengguna('operator.tp2'))
            ->get(route('veteran.ekspor', ['jenis' => 'SEROJA', 'status' => 'meninggal']))->streamedContent();
        $this->assertStringContainsString('21.000.103', $isiFilter);
        $this->assertStringContainsString('Meninggal;01-10-2026', $isiFilter);
        $this->assertStringNotContainsString('21.000.102', $isiFilter);

        $isiPusat = $this->actingAs($this->pengguna('admin.pusat'))->get(route('veteran.ekspor'))->streamedContent();
        $this->assertStringContainsString('23.000.104', $isiPusat);
    }

    public function test_ekspor_menetralkan_isian_yang_terbaca_sebagai_rumus(): void
    {
        $veteran = $this->buatVeteranUji($this->satuan('TP-II Bandung (contoh)'), '3273000000004111', '21000111');
        $veteran->cavet->update(['nama' => '=HYPERLINK("http://contoh.invalid")']);

        $isi = $this->actingAs($this->pengguna('operator.tp2'))->get(route('veteran.ekspor'))->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $isi);
    }

    public function test_tombol_unduh_csv_membawa_filter_aktif(): void
    {
        $this->siapkanVeteranBerfilter();

        $this->actingAs($this->pengguna('operator.tp2'))->get(route('veteran.index', ['jenis' => 'SEROJA', 'status' => 'hidup']))
            ->assertSee(e(route('veteran.ekspor', ['jenis' => 'SEROJA', 'status' => 'hidup'])), false)
            ->assertSee('Unduh CSV');
    }
}
