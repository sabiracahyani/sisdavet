<?php

namespace Tests\Feature;

use App\Models\Cavet;
use App\Models\Provinsi;
use App\Models\Veteran;
use App\Services\DashboardService;
use App\Support\PetaProvinsi;
use Database\Seeders\DemoVeteranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// FR-016, BR-08, BR-18, BR-19, BR-27, keputusan D-6.
class DashboardTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    private const FILTER = ['semua' => null, 'hidup' => true, 'meninggal' => false];

    public function test_berkas_peta_memuat_38_provinsi_yang_cocok_dengan_tabel_provinsi(): void
    {
        $this->assertCount(38, PetaProvinsi::data()['provinsi']);
        $this->assertSame(38, Provinsi::count());

        foreach (Provinsi::pluck('nama') as $nama) {
            $this->assertNotNull(PetaProvinsi::untuk($nama), "Provinsi {$nama} tidak ada di berkas peta.");
        }
    }

    public function test_angka_dashboard_sama_dengan_hitungan_langsung_untuk_tiap_peran_dan_filter(): void
    {
        $this->seed(DemoVeteranSeeder::class);
        $this->assertGreaterThan(0, Veteran::where('hidup', false)->count(), 'Data demo harus memuat veteran meninggal.');
        $this->assertGreaterThan(0, Veteran::whereNull('tanggal_kep')->count(), 'Data demo harus memuat veteran menunggu KEP.');
        $this->assertGreaterThan(0, Veteran::whereHas('golongan.jenisVeteran', fn ($q) => $q->where('kode', 'like', 'ANUMERTA_%'))->count(), 'Data demo harus memuat veteran Anumerta.');

        foreach (['operator.tp2', 'operator.tp1', 'admin.pusat'] as $username) {
            $pengguna = $this->pengguna($username);

            // Pembanding: veteran dalam cakupan dimuat sebagai model lalu dihitung di PHP,
            // terpisah dari query agregat DashboardService. Dimuat sekali per peran karena basis data jauh.
            $veteranCakupan = Veteran::dalamCakupan($pengguna)
                ->with('cavet:id,provinsi_id', 'golongan.jenisVeteran:id,kode')
                ->get();
            $jumlahCavet = Cavet::dalamCakupan($pengguna)->count();

            foreach (self::FILTER as $kunci => $hidup) {
                $respons = $this->actingAs($pengguna)->get(route('dashboard', ['status' => $kunci]))->assertOk();
                $harapan = $veteranCakupan->when($hidup !== null, fn ($v) => $v->where('hidup', $hidup));

                $this->assertSame($harapan->count(), $respons->viewData('total'), "Total {$username} {$kunci}");

                foreach (DashboardService::URUTAN_JENIS as $kode) {
                    $this->assertSame(
                        $harapan->filter(fn ($v) => DashboardService::kelompok($v->golongan->jenisVeteran->kode) === $kode)->count(),
                        $respons->viewData('ringkasan')[$kode],
                        "Jenis {$kode} {$username} {$kunci}",
                    );
                }

                $dalamCakupan = $respons->viewData('provinsi')->where('dalamCakupan', true);
                foreach ($dalamCakupan as $baris) {
                    $this->assertSame(
                        $harapan->filter(fn ($v) => $v->cavet->provinsi_id === $baris->id)->count(),
                        $baris->jumlah,
                        "Provinsi {$baris->nama} {$username} {$kunci}",
                    );
                    $this->assertSame($baris->jumlah, array_sum($baris->perJenis));
                }

                // Setiap veteran dalam cakupan jatuh ke provinsi yang ditandai dalam cakupan.
                $this->assertSame($harapan->count(), $dalamCakupan->sum('jumlah'));

                $this->assertSame($jumlahCavet, $respons->viewData('cavetPerStatus')->sum('jumlah'));
                $this->assertSame($harapan->whereNull('tanggal_kep')->count(), $respons->viewData('menungguKep'), "Menunggu KEP {$username} {$kunci}");
            }
        }
    }

    public function test_sebaran_memakai_domisili_dan_provinsi_di_luar_cakupan_tanpa_angka(): void
    {
        $this->seed(DemoVeteranSeeder::class);
        $jatim = Provinsi::where('nama', 'JAWA TIMUR')->firstOrFail();
        $dki = Provinsi::where('nama', 'DKI JAKARTA')->firstOrFail();

        // operator.tp2 (TP-II Bandung) punya veteran berdomisili DKI Jakarta. DKI masuk cakupan (D-6).
        $tp2 = $this->actingAs($this->pengguna('operator.tp2'))->get(route('dashboard'))->assertOk();
        $baris = $tp2->viewData('provinsi')->keyBy('id');
        $this->assertTrue($baris[$dki->id]->dalamCakupan);
        $this->assertGreaterThan(0, $baris[$dki->id]->jumlah);

        // Jawa Timur hanya berisi veteran satuan Surabaya dan Malang, jadi di luar cakupan TP-II Bandung.
        $this->assertFalse($baris[$jatim->id]->dalamCakupan);
        $this->assertNull($baris[$jatim->id]->jumlah);
        $this->assertNull($baris[$jatim->id]->perJenis);
        $tp2->assertSee('Jawa Timur: di luar cakupan')
            ->assertDontSee('aria-label="Jawa Timur,', false)
            ->assertSee('Di luar cakupan');

        // Membuka rincian Jawa Timur lewat URL tetap tidak menampilkan angka.
        $this->actingAs($this->pengguna('operator.tp2'))
            ->get(route('dashboard', ['provinsi' => $jatim->id]))
            ->assertOk()
            ->assertSee('Provinsi ini di luar cakupan satuan Anda, jadi angkanya tidak ditampilkan.');

        // Pusat melihat angka Jawa Timur.
        $pusat = $this->actingAs($this->pengguna('admin.pusat'))
            ->get(route('dashboard', ['provinsi' => $jatim->id]))
            ->assertOk()
            ->assertDontSee('Di luar cakupan');
        $jumlahJatim = Veteran::whereHas('cavet', fn ($q) => $q->where('provinsi_id', $jatim->id))->count();
        $this->assertSame($jumlahJatim, $pusat->viewData('terpilih')->jumlah);
        $pusat->assertSee('aria-label="Jawa Timur, '.$jumlahJatim.' veteran"', false);
    }

    public function test_rincian_provinsi_mengikuti_filter_hidup_atau_meninggal(): void
    {
        $bandung = $this->satuan('TP-II Bandung (contoh)');
        $hidup = $this->buatVeteranUji($bandung, '3273000000005001', '09000001');
        $meninggal = $this->buatVeteranUji($bandung, '3273000000005002', '09000002');
        $meninggal->update(['hidup' => false]);
        $jabar = $hidup->cavet->provinsi_id;

        $pusat = $this->pengguna('admin.pusat');
        $cek = fn (string $status, int $harapan) => $this->assertSame(
            $harapan,
            $this->actingAs($pusat)->get(route('dashboard', ['status' => $status, 'provinsi' => $jabar]))
                ->assertOk()->viewData('terpilih')->jumlah,
        );

        $cek('semua', 2);
        $cek('hidup', 1);
        $cek('meninggal', 1);

        // Nilai filter tidak dikenal diperlakukan sebagai semua.
        $this->assertSame('semua', $this->actingAs($pusat)->get(route('dashboard', ['status' => 'abc']))->viewData('filter'));
    }

    public function test_dashboard_tanpa_veteran_menampilkan_keadaan_kosong(): void
    {
        $this->actingAs($this->pengguna('operator.tp2'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada veteran dalam cakupan Anda.')
            ->assertSee('Belum ada provinsi yang dipilih.');
    }

    public function test_kelas_warna_peta(): void
    {
        $this->assertSame([], PetaProvinsi::ambang(0));
        $this->assertSame([1, 2, 3], PetaProvinsi::ambang(3));
        $this->assertSame([3, 6, 9, 10], PetaProvinsi::ambang(10));
        $this->assertSame([4, 8, 12, 15], PetaProvinsi::ambang(15));

        $ambang = PetaProvinsi::ambang(10);
        $this->assertSame(PetaProvinsi::WARNA_NOL, PetaProvinsi::warna(0, $ambang));
        $this->assertSame(PetaProvinsi::WARNA_KELAS[0], PetaProvinsi::warna(1, $ambang));
        $this->assertSame(PetaProvinsi::WARNA_KELAS[3], PetaProvinsi::warna(10, $ambang));

        // Satu kelas saja tetap memakai warna tergelap.
        $this->assertSame(PetaProvinsi::WARNA_KELAS[3], PetaProvinsi::warna(1, PetaProvinsi::ambang(1)));
        $this->assertSame('1 sampai 3', PetaProvinsi::legenda($ambang)[1]['label']);
    }

    public function test_seeder_veteran_demo_aman_dijalankan_ulang_dan_npv_unik(): void
    {
        $this->seed(DemoVeteranSeeder::class);
        $jumlah = Veteran::count();
        $this->seed(DemoVeteranSeeder::class);

        $this->assertSame($jumlah, Veteran::count());
        $this->assertSame($jumlah, Veteran::distinct('npv')->count('npv'));
        $this->assertSame(0, Cavet::where('nik', 'not like', '99%')->count());
    }

    // Versi 1.3: tahun dashboard adalah tahun KEP. Veteran yang menunggu KEP tidak masuk tahun mana pun.
    public function test_filter_tahun_kep_sama_dengan_hitungan_langsung(): void
    {
        $this->seed(DemoVeteranSeeder::class);

        foreach (['operator.tp2', 'admin.pusat'] as $username) {
            $pengguna = $this->pengguna($username);
            $veteranCakupan = Veteran::dalamCakupan($pengguna)
                ->with('cavet:id,provinsi_id', 'golongan.jenisVeteran:id,kode')
                ->get();
            $tahunHarapan = $veteranCakupan->whereNotNull('tanggal_kep')->map(fn ($v) => (int) $v->tanggal_kep->format('Y'))
                ->unique()->sortDesc()->values()->all();

            $awal = $this->actingAs($pengguna)->get(route('dashboard'))->assertOk();
            $this->assertSame($tahunHarapan, $awal->viewData('pilihanTahun'), "Pilihan tahun {$username}");
            $this->assertGreaterThan(1, count($tahunHarapan), 'Data demo harus memuat lebih dari satu tahun.');

            foreach ($tahunHarapan as $tahun) {
                foreach (['semua' => null, 'meninggal' => false] as $kunci => $hidup) {
                    $respons = $this->actingAs($pengguna)->get(route('dashboard', ['tahun' => $tahun, 'status' => $kunci]))->assertOk();
                    $harapan = $veteranCakupan
                        ->filter(fn ($v) => $v->tanggal_kep !== null && (int) $v->tanggal_kep->format('Y') === $tahun)
                        ->when($hidup !== null, fn ($v) => $v->where('hidup', $hidup));

                    $this->assertSame($tahun, $respons->viewData('tahun'));
                    $this->assertSame($harapan->count(), $respons->viewData('total'), "Total {$username} {$tahun} {$kunci}");
                    foreach (DashboardService::URUTAN_JENIS as $kode) {
                        $this->assertSame(
                            $harapan->filter(fn ($v) => DashboardService::kelompok($v->golongan->jenisVeteran->kode) === $kode)->count(),
                            $respons->viewData('ringkasan')[$kode],
                            "Jenis {$kode} {$username} {$tahun} {$kunci}",
                        );
                    }
                    foreach ($respons->viewData('provinsi')->where('dalamCakupan', true) as $baris) {
                        $this->assertSame(
                            $harapan->filter(fn ($v) => $v->cavet->provinsi_id === $baris->id)->count(),
                            $baris->jumlah,
                            "Provinsi {$baris->nama} {$username} {$tahun} {$kunci}",
                        );
                    }
                }
            }
        }

        // Tahun tanpa data atau bukan angka diabaikan: kembali ke semua tahun.
        $pusat = $this->pengguna('admin.pusat');
        $this->actingAs($pusat)->get(route('dashboard', ['tahun' => 1990]))->assertOk()
            ->assertViewHas('tahun', null)
            ->assertViewHas('total', Veteran::count());
        $this->actingAs($pusat)->get(route('dashboard', ['tahun' => 'abc']))->assertOk()->assertViewHas('tahun', null);

        // Tautan peta dan tombol status membawa tahun yang dipilih, dan keterangan menyebut tahunnya.
        $tahun = $this->actingAs($pusat)->get(route('dashboard'))->viewData('pilihanTahun')[0];
        $this->actingAs($pusat)->get(route('dashboard', ['tahun' => $tahun]))
            ->assertSee(e(route('dashboard', ['status' => 'hidup', 'tahun' => $tahun])), false)
            ->assertSee("hidup dan meninggal dengan KEP tahun {$tahun}");
    }
}
