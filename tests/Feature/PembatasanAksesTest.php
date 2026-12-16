<?php

namespace Tests\Feature;

use App\Models\Cavet;
use App\Models\PengajuanAhliWaris;
use App\Models\Satuan;
use App\Models\StatusPengajuan;
use App\Models\Veteran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// FR-002 Pembatasan akses menurut peran dan hierarki satuan (BR-08, NFR-S2).
class PembatasanAksesTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Rute uji untuk memastikan middleware peran menolak di sisi server.
        Route::middleware(['web', 'auth', 'peran:PUSAT'])->get('/_uji/khusus-pusat', fn () => 'ok');
        Route::middleware(['web', 'auth', 'peran:TP2,TP1'])->get('/_uji/khusus-tp', fn () => 'ok');
    }

    public function test_middleware_peran_menolak_peran_lain_dengan_403(): void
    {
        $this->actingAs($this->pengguna('admin.pusat'))->get('/_uji/khusus-pusat')->assertOk();
        $this->actingAs($this->pengguna('operator.tp1'))->get('/_uji/khusus-pusat')->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp2'))->get('/_uji/khusus-pusat')->assertForbidden();

        $this->actingAs($this->pengguna('operator.tp2'))->get('/_uji/khusus-tp')->assertOk();
        $this->actingAs($this->pengguna('operator.tp1'))->get('/_uji/khusus-tp')->assertOk();
        $this->actingAs($this->pengguna('admin.pusat'))->get('/_uji/khusus-tp')->assertForbidden();
    }

    public function test_halaman_403_berbahasa_indonesia(): void
    {
        $this->actingAs($this->pengguna('operator.tp2'))
            ->get('/_uji/khusus-pusat')
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Halaman ini tidak tersedia untuk peran atau satuan Anda.');
    }

    public function test_cakupan_satuan_mengikuti_hierarki(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $pusat = $this->pengguna('admin.pusat');

        // operator.tp2 di TP-II Bandung. operator.tp1 di TP-I Jawa Barat (induk Bandung dan Bogor).
        $this->assertSame([$this->satuan('TP-II Bandung (contoh)')->id], $tp2->satuanTerjangkauIds());

        $namaCakupanTp1 = Satuan::dalamCakupan($tp1)->orderBy('nama')->pluck('nama')->all();
        $this->assertSame(['TP-II Bandung (contoh)', 'TP-II Bogor (contoh)'], $namaCakupanTp1);

        $this->assertNull($pusat->satuanTerjangkauIds());
        $this->assertSame(Satuan::count(), Satuan::dalamCakupan($pusat)->count());
    }

    public function test_cavet_hanya_terlihat_dalam_cakupan_satuan(): void
    {
        $bandung = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000000001');
        $bogor = $this->buatCavetUji($this->satuan('TP-II Bogor (contoh)'), '3201000000000002');
        $surabaya = $this->buatCavetUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000000003');

        // TP-II hanya satuannya sendiri. Bogor dan Surabaya di luar cakupan.
        $this->assertEqualsCanonicalizing(
            [$bandung->id],
            Cavet::dalamCakupan($this->pengguna('operator.tp2'))->pluck('id')->all(),
        );

        // TP-I Jawa Barat melihat Bandung dan Bogor, tidak melihat Surabaya (TP-I Jawa Timur).
        $this->assertEqualsCanonicalizing(
            [$bandung->id, $bogor->id],
            Cavet::dalamCakupan($this->pengguna('operator.tp1'))->pluck('id')->all(),
        );

        // Pusat melihat semuanya.
        $this->assertEqualsCanonicalizing(
            [$bandung->id, $bogor->id, $surabaya->id],
            Cavet::dalamCakupan($this->pengguna('admin.pusat'))->pluck('id')->all(),
        );

        // Detail di luar cakupan tidak ditemukan lewat scope.
        $this->assertNull(Cavet::dalamCakupan($this->pengguna('operator.tp2'))->find($surabaya->id));
    }

    public function test_veteran_dan_pengajuan_mengikuti_satuan_cavet_asal(): void
    {
        $vBandung = $this->buatVeteranUji($this->satuan('TP-II Bandung (contoh)'), '3273000000000011', '01000001');
        $vSurabaya = $this->buatVeteranUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000000012', '12000001');

        $draft = StatusPengajuan::where('kode', 'DRAFT')->value('id');
        $pBandung = PengajuanAhliWaris::create(['veteran_id' => $vBandung->id, 'status_pengajuan_id' => $draft]);
        PengajuanAhliWaris::create(['veteran_id' => $vSurabaya->id, 'status_pengajuan_id' => $draft]);

        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');

        $this->assertSame([$vBandung->id], Veteran::dalamCakupan($tp2)->pluck('id')->all());
        $this->assertSame([$vBandung->id], Veteran::dalamCakupan($tp1)->pluck('id')->all());
        $this->assertSame(2, Veteran::dalamCakupan($this->pengguna('admin.pusat'))->count());

        $this->assertSame([$pBandung->id], PengajuanAhliWaris::dalamCakupan($tp2)->pluck('id')->all());
    }

    public function test_dashboard_menampilkan_cakupan_sesuai_peran(): void
    {
        $this->actingAs($this->pengguna('operator.tp1'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('TP-II Bandung (contoh)')
            ->assertSee('TP-II Bogor (contoh)')
            ->assertDontSee('TP-II Surabaya (contoh)');

        $this->actingAs($this->pengguna('admin.pusat'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Seluruh satuan di Indonesia.');
    }

    public function test_menu_hanya_memuat_halaman_yang_sudah_ada(): void
    {
        // Menu muncul setelah rutenya dibuat. Manajemen pengguna belum dibangun.
        $this->actingAs($this->pengguna('admin.pusat'))
            ->get(route('dashboard'))
            ->assertSee('Dashboard')
            ->assertSee('Verifikasi akhir')
            ->assertSee('Data veteran')
            ->assertSee('Penetapan ahli waris')
            ->assertDontSee('Ajukan ahli waris')
            ->assertDontSee('Manajemen pengguna');

        // Menu tiap peran berbeda (Appendix C).
        $this->actingAs($this->pengguna('operator.tp2'))
            ->get(route('dashboard'))
            ->assertSee('Penelitian dan penyaringan (litring)')
            ->assertSee('Ajukan ahli waris')
            ->assertSee('Litring ahli waris')
            ->assertDontSee('Verifikasi akhir')
            ->assertDontSee('Penetapan ahli waris');
    }
}
