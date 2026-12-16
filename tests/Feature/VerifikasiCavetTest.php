<?php

namespace Tests\Feature;

use App\Enums\KodeStatusCavet;
use App\Enums\TingkatVerifikasi;
use App\Models\Cavet;
use App\Models\DokumenCavet;
use App\Models\JenisDokumen;
use App\Models\JenisVeteran;
use App\Models\RiwayatStatusCavet;
use App\Models\StatusCavet;
use App\Models\VerifikasiCavet;
use App\Services\CavetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// FR-006, FR-009, FR-010, FR-011, FR-021, FR-022, matriks alur status.
class VerifikasiCavetTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-04 10:00:00');
        Storage::fake(config('sisdavet.disk_dokumen'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cavetBandung(string $nik, KodeStatusCavet $status = KodeStatusCavet::DRAFT): Cavet
    {
        return $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), $nik, $status);
    }

    private function kode(Cavet $cavet): KodeStatusCavet
    {
        return $cavet->fresh()->status->kode;
    }

    private function jumlahRiwayat(Cavet $cavet): int
    {
        return RiwayatStatusCavet::where('cavet_id', $cavet->id)->count();
    }

    private function riwayatTerakhir(Cavet $cavet): RiwayatStatusCavet
    {
        return RiwayatStatusCavet::where('cavet_id', $cavet->id)->latest('id')->firstOrFail();
    }

    public function test_tp2_meneruskan_draft_lengkap_ke_tp1(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $cavet = $this->lengkapiCavetUji($this->cavetBandung('3273000000002001'));

        $this->actingAs($tp2)->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1'])
            ->assertRedirect(route('verifikasi.index'))
            ->assertSessionHas('berhasil', "Cavet {$cavet->nama} berhasil diteruskan ke TP-I.");

        $this->assertSame(KodeStatusCavet::DIAJUKAN_KE_TP1, $this->kode($cavet));
        $this->assertSame(1, $this->jumlahRiwayat($cavet));
        $riwayat = $this->riwayatTerakhir($cavet);
        $this->assertSame(StatusCavet::idDari(KodeStatusCavet::DRAFT), $riwayat->status_asal_id);
        $this->assertSame($tp2->id, $riwayat->pengguna_id);

        $verifikasi = VerifikasiCavet::where('cavet_id', $cavet->id)->sole();
        $this->assertSame(TingkatVerifikasi::TP2, $verifikasi->tingkat);
        $this->assertTrue($verifikasi->ttd_atasan);
    }

    public function test_teruskan_ditolak_tanpa_centang_tanda_tangan_atasan(): void
    {
        $cavet = $this->lengkapiCavetUji($this->cavetBandung('3273000000002002'));

        $this->actingAs($this->pengguna('operator.tp2'))
            ->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '0'])
            ->assertSessionHasErrors(['ttd_atasan' => 'Centang tanda tangan atasan pada berkas fisik terlebih dahulu.']);

        $this->assertSame(KodeStatusCavet::DRAFT, $this->kode($cavet));
        $this->assertSame(0, $this->jumlahRiwayat($cavet));
        $this->assertSame(0, VerifikasiCavet::count());
    }

    public function test_teruskan_ditolak_dengan_daftar_kekurangan(): void
    {
        $cavet = $this->cavetBandung('3273000000002003');
        DokumenCavet::create([
            'cavet_id' => $cavet->id,
            'jenis_dokumen_id' => JenisDokumen::where('nama', 'FV-1')->value('id'),
            'nama_file' => 'fv1.pdf', 'path' => 'x/fv1.pdf', 'mime_type' => 'application/pdf', 'ukuran' => 10,
        ]);

        $this->actingAs($this->pengguna('operator.tp2'))
            ->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1'])
            ->assertSessionHasErrors('kelengkapan');

        $pesan = session('errors')->get('kelengkapan');
        $this->assertContains('Predikat dan masa bakti belum lengkap, sehingga golongan belum dapat dihitung.', $pesan);
        $this->assertContains('Riwayat perjuangan belum diisi.', $pesan);
        $this->assertContains(
            // NIK uji tidak cocok dengan tanggal lahir, jadi surat Dukcapil ikut wajib (FR-027).
            'Dokumen wajib belum diunggah: FV-2, Fotokopi surat perintah, SKCK, Fotokopi KTP, Fotokopi KK, Pas foto 4x6 (3 lembar), Surat keterangan Dukcapil.',
            $pesan,
        );
        $this->assertSame(KodeStatusCavet::DRAFT, $this->kode($cavet));
    }

    public function test_tp1_meneruskan_ke_pusat_dengan_fv7(): void
    {
        $tp1 = $this->pengguna('operator.tp1');
        $cavet = $this->lengkapiCavetUji($this->cavetBandung('3273000000002004', KodeStatusCavet::DIAJUKAN_KE_TP1));

        // Tanpa FV-7 ditolak.
        $this->actingAs($tp1)->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1'])
            ->assertSessionHasErrors(['berkas_fv7' => 'Unggah berita acara litring (FV-7) sebelum meneruskan ke Pusat.']);
        $this->assertSame(KodeStatusCavet::DIAJUKAN_KE_TP1, $this->kode($cavet));

        $this->actingAs($tp1)->post(route('verifikasi.teruskan', $cavet), [
            'ttd_atasan' => '1',
            'berkas_fv7' => UploadedFile::fake()->create('fv7-fiktif.pdf', 50, 'application/pdf'),
        ])->assertSessionHas('berhasil', "Cavet {$cavet->nama} berhasil diteruskan ke Pusat.");

        $this->assertSame(KodeStatusCavet::DITERUSKAN_KE_PUSAT, $this->kode($cavet));
        $this->assertSame(1, $this->jumlahRiwayat($cavet));
        $this->assertSame(TingkatVerifikasi::TP1, VerifikasiCavet::where('cavet_id', $cavet->id)->sole()->tingkat);

        $fv7 = DokumenCavet::where('cavet_id', $cavet->id)
            ->where('jenis_dokumen_id', JenisDokumen::where('nama', JenisDokumen::NAMA_FV7)->value('id'))
            ->sole();
        Storage::disk(config('sisdavet.disk_dokumen'))->assertExists($fv7->path);
    }

    public function test_tolak_tanpa_catatan_atau_tanpa_centang_ditolak(): void
    {
        $cavet = $this->cavetBandung('3273000000002007');
        $tp2 = $this->pengguna('operator.tp2');

        $this->actingAs($tp2)->post(route('verifikasi.tolak', $cavet), ['ttd_atasan' => '1', 'catatan' => '  '])
            ->assertSessionHasErrors(['catatan' => 'Catatan wajib diisi.']);
        $this->actingAs($tp2)->post(route('verifikasi.tolak', $cavet), ['catatan' => 'Berkas tidak sesuai.'])
            ->assertSessionHasErrors('ttd_atasan');

        $this->assertSame(KodeStatusCavet::DRAFT, $this->kode($cavet));
        $this->assertSame(0, $this->jumlahRiwayat($cavet));
    }

    // Revisi PRD 1.2: tidak ada lagi pengembalian berkas, termasuk ajukan ulang setelah perbaikan.
    public function test_rute_kembalikan_dan_ajukan_ulang_tidak_ada(): void
    {
        $cavet = $this->cavetBandung('3273000000002006', KodeStatusCavet::DIAJUKAN_KE_TP1);

        $this->actingAs($this->pengguna('operator.tp1'))
            ->post("/verifikasi/{$cavet->id}/kembalikan", ['ttd_atasan' => '1', 'catatan' => 'Perbaiki KTP.'])
            ->assertNotFound();
        $this->actingAs($this->pengguna('operator.tp2'))
            ->post("/verifikasi/{$cavet->id}/ajukan-ulang")
            ->assertNotFound();

        $this->assertSame(KodeStatusCavet::DIAJUKAN_KE_TP1, $this->kode($cavet));
        $this->assertNull(StatusCavet::where('kode', 'DIKEMBALIKAN')->first());
    }

    public function test_tolak_dari_antrean_tp2_dan_tp1(): void
    {
        $draft = $this->cavetBandung('3273000000002008');
        $diajukan = $this->cavetBandung('3273000000002009', KodeStatusCavet::DIAJUKAN_KE_TP1);

        $this->actingAs($this->pengguna('operator.tp2'))
            ->post(route('verifikasi.tolak', $draft), ['ttd_atasan' => '1', 'catatan' => 'Bukan cavet.'])
            ->assertSessionHas('berhasil', "Berkas {$draft->nama} ditolak. TP-II dapat mengajukannya kembali sebagai cavet baru.");
        $this->actingAs($this->pengguna('operator.tp1'))
            ->post(route('verifikasi.tolak', $diajukan), ['ttd_atasan' => '1', 'catatan' => 'Data tidak sesuai.'])
            ->assertSessionHas('berhasil');

        $this->assertSame(KodeStatusCavet::DITOLAK, $this->kode($draft));
        $this->assertSame(KodeStatusCavet::DITOLAK, $this->kode($diajukan));
        $this->assertSame('Bukan cavet.', $this->riwayatTerakhir($draft)->catatan);
        $this->assertSame(1, VerifikasiCavet::where('cavet_id', $diajukan->id)->count());

        // DITOLAK keluar dari antrean, tidak bisa diproses lagi.
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('verifikasi.show', $draft))->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp2'))
            ->post(route('verifikasi.teruskan', $draft), ['ttd_atasan' => '1'])
            ->assertForbidden();
    }

    // BR-03: berkas yang salah ditolak TP-I, lalu TP-II mengajukannya kembali sebagai cavet baru.
    public function test_berkas_ditolak_diajukan_kembali_sebagai_cavet_baru(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $lama = $this->cavetBandung('3273000000002010', KodeStatusCavet::DIAJUKAN_KE_TP1);

        $this->actingAs($tp1)->post(route('verifikasi.tolak', $lama), [
            'ttd_atasan' => '1',
            'catatan' => 'Fotokopi KTP tidak terbaca.',
        ])->assertSessionHasNoErrors();

        // TP-II melihat catatan penolakan dan tautan pendaftaran baru, tetapi tidak bisa mengubah berkas lama.
        $this->actingAs($tp2)->get(route('cavet.index'))->assertSee('Fotokopi KTP tidak terbaca.');
        $this->actingAs($tp2)->get(route('cavet.show', $lama))->assertOk()
            ->assertSee('Berkas ini ditolak dan tidak dapat diubah.')
            ->assertSee('Fotokopi KTP tidak terbaca.')
            ->assertSee('Daftarkan cavet baru')
            ->assertDontSee(route('cavet.edit', $lama));
        $this->actingAs($tp2)->get(route('cavet.edit', $lama))->assertForbidden();
        $this->actingAs($tp2)->post(route('cavet.dokumen.store', $lama), [
            'jenis_dokumen_id' => JenisDokumen::where('nama', 'FV-1')->value('id'),
            'berkas' => UploadedFile::fake()->create('fv1.pdf', 50, 'application/pdf'),
        ])->assertForbidden();

        // TP-I tidak melihat tautan pendaftaran karena tidak boleh menambah cavet.
        $this->actingAs($tp1)->get(route('cavet.show', $lama))->assertOk()->assertDontSee('Daftarkan cavet baru');

        // Pendaftaran baru dengan NIK yang sama diterima sebagai DRAFT. Berkas lama dan riwayatnya tetap.
        $this->actingAs($tp2)->post(route('cavet.store'), [
            'nik' => '3273000000002010',
            'nama' => 'Pejuang Fiktif Diajukan Kembali',
            'tempat_lahir' => 'Kota Contoh',
            'tanggal_lahir' => '1950-08-17',
            'jenis_kelamin' => 'L',
            'kategori_id' => $lama->kategori_id,
            'alamat' => 'Jalan Fiktif Nomor 2',
            'provinsi_id' => $lama->provinsi_id,
            'tanggal_pendaftaran' => now()->toDateString(),
            'jenis_veteran_id' => JenisVeteran::where('kode', 'PKRI')->value('id'),
            'masa_bakti_tahun' => 4,
            'masa_bakti_bulan' => 0,
        ])->assertSessionHasNoErrors();

        $baru = Cavet::where('nik', '3273000000002010')->whereKeyNot($lama->id)->sole();
        $this->assertSame(KodeStatusCavet::DRAFT, $baru->status->kode);
        $this->assertSame(KodeStatusCavet::DITOLAK, $this->kode($lama));
        $this->assertSame('Fotokopi KTP tidak terbaca.', $this->riwayatTerakhir($lama)->catatan);
    }

    public function test_transisi_di_luar_matriks_ditolak_service(): void
    {
        $layanan = app(CavetService::class);
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $pusat = $this->pengguna('admin.pusat');

        $kasus = [
            // TP-I tidak boleh memproses DRAFT.
            fn () => $layanan->tolak($this->cavetBandung('3273000000002101'), $tp1, true, 'catatan'),
            // TP-II tidak boleh memproses DIAJUKAN_KE_TP1.
            fn () => $layanan->tolak($this->cavetBandung('3273000000002102', KodeStatusCavet::DIAJUKAN_KE_TP1), $tp2, true, 'catatan'),
            // TP-II meneruskan berkas yang sudah DIAJUKAN_KE_TP1.
            fn () => $layanan->teruskanTp2($this->lengkapiCavetUji($this->cavetBandung('3273000000002103', KodeStatusCavet::DIAJUKAN_KE_TP1)), $tp2, true),
            // Status akhir tidak berubah lagi.
            fn () => $layanan->tolak($this->cavetBandung('3273000000002104', KodeStatusCavet::DITOLAK), $tp2, true, 'catatan'),
            fn () => $layanan->tolak($this->cavetBandung('3273000000002105', KodeStatusCavet::MS), $tp1, true, 'catatan'),
            // Pusat tidak menolak lewat jalur verifikasi TP. Hasil sidang dicatat sebagai TMS (BR-05).
            fn () => $layanan->tolak($this->cavetBandung('3273000000002106', KodeStatusCavet::DITERUSKAN_KE_PUSAT), $pusat, true, 'catatan'),
            // Berkas DITOLAK tidak dapat diteruskan lagi. Pengajuan berikutnya sebagai cavet baru (BR-11).
            fn () => $layanan->teruskanTp2($this->lengkapiCavetUji($this->cavetBandung('3273000000002107', KodeStatusCavet::DITOLAK)), $tp2, true),
        ];

        foreach ($kasus as $i => $aksi) {
            try {
                $aksi();
                $this->fail("Kasus {$i} seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('status', $e->errors(), "Kasus {$i}");
            }
        }

        $this->assertSame(0, RiwayatStatusCavet::count());
        $this->assertSame(0, VerifikasiCavet::count());
    }

    public function test_verifikasi_di_luar_cakupan_ditolak(): void
    {
        $cavet = $this->lengkapiCavetUji($this->cavetBandung('3273000000002201'));
        $diajukan = $this->cavetBandung('3273000000002202', KodeStatusCavet::DIAJUKAN_KE_TP1);
        $tp2Bogor = $this->penggunaDiSatuan('operator.tp2', 'TP-II Bogor (contoh)');
        $tp1JawaTimur = $this->penggunaDiSatuan('operator.tp1', 'TP-I Jawa Timur (contoh)');

        $this->actingAs($tp2Bogor)->get(route('verifikasi.show', $cavet))->assertForbidden();
        $this->actingAs($tp2Bogor)->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1'])->assertForbidden();
        $this->actingAs($tp1JawaTimur)->post(route('verifikasi.tolak', $diajukan), ['ttd_atasan' => '1', 'catatan' => 'x'])->assertForbidden();

        // Admin Pusat tidak memakai layar verifikasi TP.
        $this->actingAs($this->pengguna('admin.pusat'))->get(route('verifikasi.index'))->assertForbidden();

        $this->assertSame(KodeStatusCavet::DRAFT, $this->kode($cavet));
        $this->assertSame(KodeStatusCavet::DIAJUKAN_KE_TP1, $this->kode($diajukan));
    }

    public function test_antrean_dan_layar_verifikasi_per_peran(): void
    {
        $draft = $this->cavetBandung('3273000000002301');
        $diajukan = $this->cavetBandung('3273000000002302', KodeStatusCavet::DIAJUKAN_KE_TP1);
        $this->buatCavetUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000002303', KodeStatusCavet::DIAJUKAN_KE_TP1);

        $this->actingAs($this->pengguna('operator.tp2'))->get(route('verifikasi.index'))->assertOk()
            ->assertSee('3273000000002301')
            ->assertDontSee('3273000000002302');

        $this->actingAs($this->pengguna('operator.tp1'))->get(route('verifikasi.index'))->assertOk()
            ->assertSee('3273000000002302')
            ->assertDontSee('3273000000002301')
            ->assertDontSee('3578000000002303');

        // Layar TP-II: centang, dua tombol (tanpa Kembalikan), dan daftar kekurangan karena dokumen belum ada.
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('verifikasi.show', $draft))->assertOk()
            ->assertSee('Tanda tangan atasan pada berkas fisik sudah ada')
            ->assertSee('Teruskan ke TP-I')
            ->assertSee('Tolak berkas')
            ->assertDontSee('Kembalikan')
            ->assertSee('Belum dapat diteruskan ke TP-I');

        $this->actingAs($this->pengguna('operator.tp1'))->get(route('verifikasi.show', $diajukan))->assertOk()
            ->assertSee('Teruskan ke Pusat')
            ->assertSee('Tolak berkas')
            ->assertDontSee('Kembalikan')
            ->assertSee('Berita acara litring (FV-7)');
    }

    public function test_rangkaian_lengkap_tercatat_di_riwayat(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $cavet = $this->lengkapiCavetUji($this->cavetBandung('3273000000002401'));

        $this->actingAs($tp2)->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1']);
        $this->actingAs($tp1)->post(route('verifikasi.teruskan', $cavet), [
            'ttd_atasan' => '1',
            'berkas_fv7' => UploadedFile::fake()->create('fv7.pdf', 10, 'application/pdf'),
        ]);

        $this->assertSame(KodeStatusCavet::DITERUSKAN_KE_PUSAT, $this->kode($cavet));
        $urutan = RiwayatStatusCavet::where('cavet_id', $cavet->id)->orderBy('id')->with('statusTujuan')->get()
            ->map(fn ($r) => $r->statusTujuan->kode->value)->all();
        $this->assertSame(['DIAJUKAN_KE_TP1', 'DITERUSKAN_KE_PUSAT'], $urutan);

        $this->actingAs($tp2)->get(route('cavet.show', [$cavet, 'tab' => 'riwayat']))->assertOk()
            ->assertSee('Diteruskan ke Pusat');
    }
}
