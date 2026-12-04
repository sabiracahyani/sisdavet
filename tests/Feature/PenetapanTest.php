<?php

namespace Tests\Feature;

use App\Enums\HasilPenetapan;
use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\Golongan;
use App\Models\Kategori;
use App\Models\PenetapanCavet;
use App\Models\Provinsi;
use App\Models\RiwayatStatusCavet;
use App\Models\UrutanNpv;
use App\Models\Veteran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// FR-008 (alasan TMS), FR-012, FR-013, FR-014, BR-05, BR-06, BR-15, BR-16, NFR-S4.
class PenetapanTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-05 10:00:00');
        Storage::fake(config('sisdavet.disk_dokumen'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cavetMenunggu(string $nik, string $kodeKategori = 'UMUM'): Cavet
    {
        $cavet = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), $nik, KodeStatusCavet::MENUNGGU_PENETAPAN);
        $cavet->update(['kategori_id' => Kategori::where('kode', $kodeKategori)->value('id')]);

        return $cavet->fresh();
    }

    private function isianMs(array $ubah = []): array
    {
        return [
            'hasil' => 'MS',
            'tanggal_sidang' => '2026-12-05',
            'nomor_berita_acara' => 'BA/001/XII/2026',
            'golongan_id' => Golongan::where('kode', 'B')->value('id'),
            ...$ubah,
        ];
    }

    private function isianTms(array $ubah = []): array
    {
        return [
            'hasil' => 'TMS',
            'tanggal_sidang' => '2026-12-05',
            'nomor_berita_acara' => 'BA/002/XII/2026',
            'alasan_tms' => 'Alasan rahasia fiktif: bukti masa bakti tidak cukup.',
            ...$ubah,
        ];
    }

    public function test_verifikasi_akhir_pusat_tanpa_pengembalian(): void
    {
        $pusat = $this->pengguna('admin.pusat');
        $cavet = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000003001', KodeStatusCavet::DITERUSKAN_KE_PUSAT);

        $this->actingAs($pusat)->get(route('verifikasi-akhir.index'))->assertOk()->assertSee('3273000000003001');
        $this->actingAs($pusat)->get(route('verifikasi-akhir.show', $cavet))->assertOk()
            ->assertSee('Selesaikan verifikasi akhir')
            ->assertDontSee('Kembalikan');

        $this->actingAs($pusat)->post(route('verifikasi-akhir.selesai', $cavet))
            ->assertRedirect(route('verifikasi-akhir.index'))
            ->assertSessionHas('berhasil');

        $this->assertSame(KodeStatusCavet::MENUNGGU_PENETAPAN, $cavet->fresh()->status->kode);
        $this->assertSame(1, RiwayatStatusCavet::where('cavet_id', $cavet->id)->count());

        // Setelah itu tidak bisa diverifikasi akhir lagi, dan TP tidak punya akses.
        $this->actingAs($pusat)->post(route('verifikasi-akhir.selesai', $cavet))->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp1'))->get(route('verifikasi-akhir.index'))->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('penetapan.index'))->assertForbidden();
    }

    public function test_ms_membuat_satu_veteran_dengan_npv_dan_golongan_pilihan_pusat(): void
    {
        $pusat = $this->pengguna('admin.pusat');
        $cavet = $this->cavetMenunggu('3273000000003002', 'AD');
        $cavet->update(['usul_golongan_id' => Golongan::where('kode', 'A')->value('id')]);

        $this->actingAs($pusat)->get(route('penetapan.show', $cavet))->assertOk()
            ->assertSee('Usulan TP-II: Golongan A');

        $this->actingAs($pusat)->post(route('penetapan.store', $cavet), $this->isianMs())
            ->assertRedirect(route('penetapan.index'))
            ->assertSessionHas('berhasil', "Cavet {$cavet->nama} ditetapkan Memenuhi syarat. NPV 21.000.001 terbit.");

        $this->assertSame(KodeStatusCavet::MS, $cavet->fresh()->status->kode);

        $veteran = Veteran::where('cavet_id', $cavet->id)->sole();
        $this->assertSame('21000001', $veteran->npv);
        $this->assertSame('21.000.001', $veteran->npv_tampil);
        $this->assertTrue($veteran->hidup);
        // Golongan B dipilih Pusat walau usulan TP-II Golongan A (BR-16).
        $this->assertSame(Golongan::where('kode', 'B')->value('id'), $veteran->golongan_id);

        $penetapan = PenetapanCavet::where('cavet_id', $cavet->id)->sole();
        $this->assertSame(HasilPenetapan::MS, $penetapan->hasil);
        $this->assertSame($pusat->id, $penetapan->pengguna_id);
        $this->assertSame('2026-12-05', $penetapan->tanggal_sidang->toDateString());
        $this->assertSame('BA/001/XII/2026', $penetapan->nomor_berita_acara);

        // Tepat satu baris riwayat dan tidak bisa ditetapkan dua kali.
        $this->assertSame(1, RiwayatStatusCavet::where('cavet_id', $cavet->id)->count());
        $this->actingAs($pusat)->post(route('penetapan.store', $cavet), $this->isianMs())->assertForbidden();
        $this->assertSame(1, Veteran::where('cavet_id', $cavet->id)->count());
    }

    public function test_nomor_urut_npv_berjalan_per_awalan(): void
    {
        $pusat = $this->pengguna('admin.pusat');
        $ad1 = $this->cavetMenunggu('3273000000003011', 'AD');
        $ad2 = $this->cavetMenunggu('3273000000003012', 'AD');
        $polri = $this->cavetMenunggu('3273000000003013', 'POLRI');
        $umum = $this->cavetMenunggu('3273000000003014', 'UMUM');

        foreach ([$ad1, $ad2, $polri, $umum] as $cavet) {
            $this->actingAs($pusat)->post(route('penetapan.store', $cavet), $this->isianMs())->assertSessionHasNoErrors();
        }

        $npv = fn (Cavet $c) => Veteran::where('cavet_id', $c->id)->value('npv');
        $kodeWilayah = Provinsi::find($umum->provinsi_id)->kode_npv;

        // Dua penetapan berurutan dengan awalan sama mendapat nomor berbeda.
        $this->assertSame('21000001', $npv($ad1));
        $this->assertSame('21000002', $npv($ad2));
        $this->assertSame('24000001', $npv($polri));
        // Umum memakai kode wilayah provinsi domisili.
        $this->assertSame($kodeWilayah.'000001', $npv($umum));

        $this->assertSame(2, UrutanNpv::where('awalan', '21')->value('nomor_terakhir'));
        $this->assertSame(4, Veteran::distinct()->count('npv'));
    }

    public function test_tms_menyimpan_alasan_tanpa_data_veteran(): void
    {
        $cavet = $this->cavetMenunggu('3273000000003021');

        $this->actingAs($this->pengguna('admin.pusat'))->post(route('penetapan.store', $cavet), $this->isianTms())
            ->assertSessionHas('berhasil', "Cavet {$cavet->nama} ditetapkan Tidak memenuhi syarat.");

        $this->assertSame(KodeStatusCavet::TMS, $cavet->fresh()->status->kode);
        $this->assertSame(0, Veteran::count());
        $this->assertSame(
            'Alasan rahasia fiktif: bukti masa bakti tidak cukup.',
            PenetapanCavet::where('cavet_id', $cavet->id)->value('alasan_tms'),
        );
        // Alasan tidak disalin ke riwayat.
        $this->assertNull(RiwayatStatusCavet::where('cavet_id', $cavet->id)->value('catatan'));
    }

    public function test_alasan_tms_hanya_terlihat_admin_pusat(): void
    {
        $cavet = $this->cavetMenunggu('3273000000003022');
        $this->actingAs($this->pengguna('admin.pusat'))->post(route('penetapan.store', $cavet), $this->isianTms());
        $alasan = 'Alasan rahasia fiktif';

        $this->actingAs($this->pengguna('admin.pusat'))->get(route('cavet.show', $cavet))->assertOk()
            ->assertSee($alasan)
            ->assertSee('Tidak memenuhi syarat');

        foreach (['operator.tp2', 'operator.tp1'] as $username) {
            foreach (['data', 'dokumen', 'riwayat'] as $tab) {
                $this->actingAs($this->pengguna($username))->get(route('cavet.show', [$cavet, 'tab' => $tab]))->assertOk()
                    ->assertDontSee($alasan)
                    ->assertDontSee('Alasan TMS');
            }
            $this->actingAs($this->pengguna($username))->get(route('cavet.index'))->assertDontSee($alasan);
        }
    }

    public function test_isian_penetapan_divalidasi(): void
    {
        $pusat = $this->pengguna('admin.pusat');
        $cavet = $this->cavetMenunggu('3273000000003031');
        $url = route('penetapan.store', $cavet);

        $this->actingAs($pusat)->post($url, [])->assertSessionHasErrors([
            'hasil' => 'Pilih hasil sidang.',
            'tanggal_sidang' => 'Tanggal sidang wajib diisi.',
            'nomor_berita_acara' => 'Nomor berita acara wajib diisi.',
        ]);
        $this->actingAs($pusat)->post($url, $this->isianMs(['golongan_id' => '']))
            ->assertSessionHasErrors(['golongan_id' => 'Pilih golongan untuk hasil Memenuhi syarat.']);
        $this->actingAs($pusat)->post($url, $this->isianTms(['alasan_tms' => '']))
            ->assertSessionHasErrors(['alasan_tms' => 'Alasan wajib diisi untuk hasil Tidak memenuhi syarat.']);
        $this->actingAs($pusat)->post($url, $this->isianMs(['tanggal_sidang' => '2026-12-06']))
            ->assertSessionHasErrors(['tanggal_sidang' => 'Tanggal sidang tidak boleh setelah hari ini.']);

        $this->assertSame(KodeStatusCavet::MENUNGGU_PENETAPAN, $cavet->fresh()->status->kode);
        $this->assertSame(0, PenetapanCavet::count());
        $this->assertSame(0, Veteran::count());
    }

    public function test_skenario_sc02_dari_input_sampai_npv_terbit(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $pusat = $this->pengguna('admin.pusat');

        // TP-II mendaftarkan cavet kategori AD.
        $this->actingAs($tp2)->post(route('cavet.store'), [
            'nik' => '3273000000003099',
            'nama' => 'Pejuang Fiktif Skenario',
            'tempat_lahir' => 'Kota Contoh',
            'tanggal_lahir' => '1950-08-17',
            'jenis_kelamin' => 'L',
            'kategori_id' => Kategori::where('kode', 'AD')->value('id'),
            'alamat' => 'Jalan Fiktif Nomor 9',
            'provinsi_id' => Provinsi::where('nama', 'JAWA BARAT')->value('id'),
        ])->assertSessionHasNoErrors();
        $cavet = Cavet::where('nik', '3273000000003099')->sole();
        $this->lengkapiCavetUji($cavet);

        $this->actingAs($tp2)->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($tp1)->post(route('verifikasi.teruskan', $cavet), [
            'ttd_atasan' => '1',
            'berkas_fv7' => UploadedFile::fake()->create('fv7.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->actingAs($pusat)->post(route('verifikasi-akhir.selesai', $cavet))->assertSessionHasNoErrors();
        $this->actingAs($pusat)->post(route('penetapan.store', $cavet), $this->isianMs())
            ->assertSessionHas('berhasil', 'Cavet Pejuang Fiktif Skenario ditetapkan Memenuhi syarat. NPV 21.000.001 terbit.');

        $urutan = RiwayatStatusCavet::where('cavet_id', $cavet->id)->orderBy('id')->with('statusTujuan')->get()
            ->map(fn ($r) => $r->statusTujuan->kode->value)->all();
        $this->assertSame(['DRAFT', 'DIAJUKAN_KE_TP1', 'DITERUSKAN_KE_PUSAT', 'MENUNGGU_PENETAPAN', 'MS'], $urutan);

        // Veteran terlihat oleh TP-II pendaftar lewat pencarian NPV.
        $this->actingAs($tp2)->get(route('veteran.index', ['cari' => '21.000.001']))->assertOk()
            ->assertSee('Pejuang Fiktif Skenario');
    }
}
