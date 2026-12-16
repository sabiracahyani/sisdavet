<?php

namespace Tests\Feature;

use App\Enums\HasilPenetapan;
use App\Models\PenetapanCavet;
use App\Models\Veteran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// FR-026 (pencatatan KEP), FR-016 (tahun KEP dan Menunggu KEP di dashboard), versi 1.3.
class KepVeteranTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-17 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function veteranDenganSidang(string $nik, string $npv, string $tanggalSidang = '2026-11-20'): Veteran
    {
        $veteran = $this->buatVeteranUji($this->satuan('TP-II Bandung (contoh)'), $nik, $npv);
        PenetapanCavet::create([
            'cavet_id' => $veteran->cavet_id,
            'pengguna_id' => $this->pengguna('admin.pusat')->id,
            'hasil' => HasilPenetapan::MS,
            'tanggal_sidang' => $tanggalSidang,
            'nomor_berita_acara' => "BA/{$npv}",
        ]);

        return $veteran;
    }

    private function isian(array $ubah = []): array
    {
        return ['nomor_kep' => 'KEP/1508/M/XII/2026', 'tanggal_kep' => '2026-12-15', 'nomor_urut_kep' => 7, ...$ubah];
    }

    public function test_pusat_mencatat_dan_mengoreksi_kep(): void
    {
        $pusat = $this->pengguna('admin.pusat');
        $veteran = $this->veteranDenganSidang('3273000000006001', '09000001');

        $this->actingAs($pusat)->get(route('veteran.show', $veteran))->assertOk()
            ->assertSee('Menunggu KEP')
            ->assertSee('Catat KEP');

        $this->actingAs($pusat)->put(route('veteran.kep', $veteran), $this->isian())
            ->assertRedirect()
            ->assertSessionHas('berhasil');

        $veteran->refresh();
        $this->assertSame('KEP/1508/M/XII/2026', $veteran->nomor_kep);
        $this->assertSame('2026-12-15', $veteran->tanggal_kep->toDateString());
        $this->assertSame(7, $veteran->nomor_urut_kep);
        $this->assertFalse($veteran->menungguKep());

        $this->actingAs($pusat)->get(route('veteran.show', $veteran))->assertOk()
            ->assertSee('KEP/1508/M/XII/2026')
            ->assertSee('Koreksi KEP')
            ->assertDontSee('Menunggu KEP');

        // Koreksi dengan nomor urut yang sama untuk veteran yang sama diterima.
        $this->actingAs($pusat)->put(route('veteran.kep', $veteran), $this->isian(['tanggal_kep' => '2026-12-16']))
            ->assertSessionHasNoErrors();
        $this->assertSame('2026-12-16', $veteran->fresh()->tanggal_kep->toDateString());
    }

    public function test_hanya_pusat_yang_dapat_mencatat_kep(): void
    {
        $veteran = $this->veteranDenganSidang('3273000000006002', '09000002');

        foreach (['operator.tp2', 'operator.tp1'] as $username) {
            $this->actingAs($this->pengguna($username))->put(route('veteran.kep', $veteran), $this->isian())->assertForbidden();
            // TP melihat status KEP tetapi tanpa formulir.
            $this->actingAs($this->pengguna($username))->get(route('veteran.show', $veteran))->assertOk()
                ->assertSee('Menunggu KEP')
                ->assertDontSee('Catat KEP');
        }

        $this->assertNull($veteran->fresh()->nomor_kep);
    }

    public function test_isian_kep_divalidasi(): void
    {
        $pusat = $this->pengguna('admin.pusat');
        $pertama = $this->veteranDenganSidang('3273000000006003', '09000003');
        $kedua = $this->veteranDenganSidang('3273000000006004', '09000004');

        $this->actingAs($pusat)->put(route('veteran.kep', $pertama), [])->assertSessionHasErrors([
            'nomor_kep' => 'Nomor KEP wajib diisi.',
            'tanggal_kep' => 'Tanggal KEP wajib diisi.',
            'nomor_urut_kep' => 'Nomor urut dalam KEP wajib diisi.',
        ]);
        $this->actingAs($pusat)->put(route('veteran.kep', $pertama), $this->isian(['tanggal_kep' => '2026-12-18']))
            ->assertSessionHasErrors(['tanggal_kep' => 'Tanggal KEP tidak boleh setelah hari ini.']);
        $this->actingAs($pusat)->put(route('veteran.kep', $pertama), $this->isian(['tanggal_kep' => '2026-11-19']))
            ->assertSessionHasErrors(['tanggal_kep' => 'Tanggal KEP tidak boleh sebelum tanggal sidang (20 November 2026).']);

        // Satu KEP memuat banyak veteran, tetapi nomor urutnya tidak boleh ganda.
        $this->actingAs($pusat)->put(route('veteran.kep', $pertama), $this->isian())->assertSessionHasNoErrors();
        $this->actingAs($pusat)->put(route('veteran.kep', $kedua), $this->isian())
            ->assertSessionHasErrors(['nomor_urut_kep' => 'Nomor urut ini sudah dipakai veteran lain pada KEP yang sama.']);
        $this->actingAs($pusat)->put(route('veteran.kep', $kedua), $this->isian(['nomor_urut_kep' => 8]))->assertSessionHasNoErrors();
        $this->actingAs($pusat)->put(route('veteran.kep', $kedua), $this->isian(['nomor_kep' => 'KEP/2001/M/XII/2026']))->assertSessionHasNoErrors();
    }

    public function test_dashboard_dan_daftar_veteran_memakai_kep(): void
    {
        $pusat = $this->pengguna('admin.pusat');
        $sudah = $this->veteranDenganSidang('3273000000006005', '09000005');
        $menunggu = $this->veteranDenganSidang('3273000000006006', '09000006');
        $sudah->update(['nomor_kep' => 'KEP/1/2025', 'tanggal_kep' => '2025-12-01', 'nomor_urut_kep' => 1]);

        $dashboard = $this->actingAs($pusat)->get(route('dashboard'))->assertOk();
        $this->assertSame(2, $dashboard->viewData('total'));
        $this->assertSame(1, $dashboard->viewData('menungguKep'));
        // Hanya tahun KEP yang tercatat menjadi pilihan.
        $this->assertSame([2025], $dashboard->viewData('pilihanTahun'));
        $dashboard->assertSee('Menunggu KEP')->assertSee(e(route('veteran.index', ['kep' => 'menunggu'])), false);

        $this->actingAs($pusat)->get(route('dashboard', ['tahun' => 2025]))->assertViewHas('total', 1);

        $this->actingAs($pusat)->get(route('veteran.index', ['kep' => 'menunggu']))->assertOk()
            ->assertSee('09.000.006')->assertDontSee('09.000.005')
            ->assertSee('KEP: Menunggu KEP');
        $this->actingAs($pusat)->get(route('veteran.index', ['kep' => 'ada']))->assertOk()
            ->assertSee('09.000.005')->assertDontSee('09.000.006');
    }

    public function test_daftar_veteran_dicari_dengan_nomor_pendaftaran(): void
    {
        $veteran = $this->veteranDenganSidang('3273000000006007', '09000007');
        $lain = $this->veteranDenganSidang('3273000000006008', '09000008');
        $veteran->cavet->update(['nomor_pendaftaran' => 'IX/BANDUNG/005/XII/2026']);
        $lain->cavet->update(['nomor_pendaftaran' => 'IX/BANDUNG/006/XII/2026']);

        $this->actingAs($this->pengguna('operator.tp2'))->get(route('veteran.index', ['cari' => 'bandung/005']))->assertOk()
            ->assertSee('09.000.007')->assertDontSee('09.000.008');
    }
}
