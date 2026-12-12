<?php

namespace Tests\Feature;

use App\Enums\KodeStatusCavet;
use App\Enums\TingkatVerifikasi;
use App\Models\Cavet;
use App\Models\DokumenCavet;
use App\Models\JenisDokumen;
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
        // Jumat 4 Desember 2026. Batas 14 hari kerja jatuh pada Kamis 24 Desember 2026.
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
        $this->assertContains('Usul golongan belum dipilih.', $pesan);
        $this->assertContains('Riwayat perjuangan belum diisi.', $pesan);
        $this->assertContains(
            'Dokumen wajib belum diunggah: FV-2, Fotokopi surat perintah, SKCK, Fotokopi KTP, Fotokopi KK, Pas foto 4x6 (3 lembar).',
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

    public function test_kembalikan_menyimpan_catatan_dan_batas_14_hari_kerja(): void
    {
        $tp1 = $this->pengguna('operator.tp1');
        $cavet = $this->cavetBandung('3273000000002005', KodeStatusCavet::DIAJUKAN_KE_TP1);

        $this->actingAs($tp1)->post(route('verifikasi.kembalikan', $cavet), [
            'ttd_atasan' => '1',
            'catatan' => 'Fotokopi KTP tidak terbaca.',
        ])->assertSessionHas('berhasil', "Berkas {$cavet->nama} dikembalikan ke TP-II. Batas perbaikan 24 Desember 2026.");

        $this->assertSame(KodeStatusCavet::DIKEMBALIKAN, $this->kode($cavet));
        $riwayat = $this->riwayatTerakhir($cavet);
        $this->assertSame('Fotokopi KTP tidak terbaca.', $riwayat->catatan);
        $this->assertSame('2026-12-24', $riwayat->batas_perbaikan->toDateString());
        $this->assertSame($tp1->id, $riwayat->pengguna_id);
        $this->assertSame(1, $this->jumlahRiwayat($cavet));

        // TP-II melihat catatan dan sisa hari kerja di daftar cavet dan form ubah.
        $tp2 = $this->pengguna('operator.tp2');
        $this->actingAs($tp2)->get(route('cavet.index'))
            ->assertSee('Fotokopi KTP tidak terbaca.')
            ->assertSee('Sisa 14 hari kerja');
        $this->actingAs($tp2)->get(route('cavet.edit', $cavet))
            ->assertSee('Fotokopi KTP tidak terbaca.')
            ->assertSee('Kamis, 24 Desember 2026');
    }

    public function test_tp2_boleh_mengembalikan_draft_ke_pemohon(): void
    {
        $cavet = $this->cavetBandung('3273000000002006');

        $this->actingAs($this->pengguna('operator.tp2'))->post(route('verifikasi.kembalikan', $cavet), [
            'ttd_atasan' => '1',
            'catatan' => 'Surat perintah belum ada.',
        ])->assertSessionHas('berhasil', "Berkas {$cavet->nama} dikembalikan ke pemohon. Batas perbaikan 24 Desember 2026.");

        $this->assertSame(KodeStatusCavet::DIKEMBALIKAN, $this->kode($cavet));
    }

    public function test_kembalikan_dan_tolak_tanpa_catatan_ditolak(): void
    {
        $cavet = $this->cavetBandung('3273000000002007');
        $tp2 = $this->pengguna('operator.tp2');

        foreach (['verifikasi.kembalikan', 'verifikasi.tolak'] as $rute) {
            $this->actingAs($tp2)->post(route($rute, $cavet), ['ttd_atasan' => '1', 'catatan' => '  '])
                ->assertSessionHasErrors(['catatan' => 'Catatan wajib diisi.']);
        }

        $this->assertSame(KodeStatusCavet::DRAFT, $this->kode($cavet));
        $this->assertSame(0, $this->jumlahRiwayat($cavet));
    }

    public function test_tolak_dari_antrean_tp2_dan_tp1(): void
    {
        $draft = $this->cavetBandung('3273000000002008');
        $diajukan = $this->cavetBandung('3273000000002009', KodeStatusCavet::DIAJUKAN_KE_TP1);

        $this->actingAs($this->pengguna('operator.tp2'))
            ->post(route('verifikasi.tolak', $draft), ['ttd_atasan' => '1', 'catatan' => 'Bukan cavet.'])
            ->assertSessionHas('berhasil', "Berkas {$draft->nama} ditolak.");
        $this->actingAs($this->pengguna('operator.tp1'))
            ->post(route('verifikasi.tolak', $diajukan), ['ttd_atasan' => '1', 'catatan' => 'Data tidak sesuai.'])
            ->assertSessionHas('berhasil');

        $this->assertSame(KodeStatusCavet::DITOLAK, $this->kode($draft));
        $this->assertSame(KodeStatusCavet::DITOLAK, $this->kode($diajukan));
        $this->assertSame('Bukan cavet.', $this->riwayatTerakhir($draft)->catatan);

        // DITOLAK keluar dari antrean, tidak bisa diproses lagi.
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('verifikasi.show', $draft))->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp2'))
            ->post(route('verifikasi.teruskan', $draft), ['ttd_atasan' => '1'])
            ->assertForbidden();
    }

    public function test_ajukan_ulang_dalam_batas_dan_ditolak_setelah_lewat_batas(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $cavet = $this->lengkapiCavetUji($this->cavetBandung('3273000000002010'));
        $cavet = $this->jadikanDikembalikan($cavet, '2026-12-24', $tp1);

        // Dalam batas: tolak belum boleh.
        $this->actingAs($tp1)->post(route('verifikasi.tolak', $cavet), ['catatan' => 'Tidak diperbaiki.'])
            ->assertSessionHasErrors('status');
        $this->assertSame(KodeStatusCavet::DIKEMBALIKAN, $this->kode($cavet));

        // TP-I tidak boleh mengajukan ulang (bukan di matriks).
        $this->actingAs($tp1)->post(route('verifikasi.ajukan-ulang', $cavet))->assertSessionHasErrors('status');

        // Pada hari batas, TP-II masih boleh mengajukan ulang.
        Carbon::setTestNow('2026-12-24 15:00:00');
        $this->actingAs($tp2)->post(route('verifikasi.ajukan-ulang', $cavet))
            ->assertSessionHas('berhasil', "Perbaikan cavet {$cavet->nama} berhasil diajukan ulang ke TP-I.");
        $this->assertSame(KodeStatusCavet::DIAJUKAN_KE_TP1, $this->kode($cavet));
        $this->assertSame(2, $this->jumlahRiwayat($cavet));
    }

    public function test_lewat_batas_tidak_bisa_diajukan_ulang_dan_bisa_ditolak(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $cavet = $this->lengkapiCavetUji($this->cavetBandung('3273000000002011'));
        $cavet = $this->jadikanDikembalikan($cavet, '2026-12-24', $tp1);

        Carbon::setTestNow('2026-12-25 08:00:00');

        $this->actingAs($tp2)->get(route('verifikasi.show', $cavet))->assertOk()->assertSee('Lewat batas');
        $this->actingAs($tp2)->post(route('verifikasi.ajukan-ulang', $cavet))->assertSessionHasErrors('status');
        $this->assertSame(KodeStatusCavet::DIKEMBALIKAN, $this->kode($cavet));

        // Tolak lewat batas tidak memerlukan centang.
        $this->actingAs($tp1)->post(route('verifikasi.tolak', $cavet), ['catatan' => 'Lewat batas perbaikan.'])
            ->assertSessionHas('berhasil');
        $this->assertSame(KodeStatusCavet::DITOLAK, $this->kode($cavet));
        $this->assertSame(2, $this->jumlahRiwayat($cavet));
        $this->assertSame(0, VerifikasiCavet::where('cavet_id', $cavet->id)->count());
    }

    // Temuan uji T-02: perbaikan hanya dalam batas 14 hari kerja (FR-022).
    public function test_ubah_dan_unggah_tertutup_setelah_lewat_batas(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $cavet = $this->lengkapiCavetUji($this->cavetBandung('3273000000002012'));
        $cavet = $this->jadikanDikembalikan($cavet, '2026-12-24', $this->pengguna('operator.tp1'));
        $jenis = JenisDokumen::where('nama', 'FV-1')->value('id');
        $unggah = fn () => $this->actingAs($tp2)->post(route('cavet.dokumen.store', $cavet), [
            'jenis_dokumen_id' => $jenis,
            'berkas' => UploadedFile::fake()->create('fv1.pdf', 50, 'application/pdf'),
        ]);

        // Pada hari batas, perbaikan masih boleh.
        Carbon::setTestNow('2026-12-24 15:00:00');
        $this->actingAs($tp2)->get(route('cavet.edit', $cavet))->assertOk();
        $unggah()->assertSessionHasNoErrors()->assertRedirect();

        // Sehari setelah batas, ubah data dan unggah dokumen ditolak, tombolnya tidak tampil.
        Carbon::setTestNow('2026-12-25 08:00:00');
        $this->actingAs($tp2)->get(route('cavet.edit', $cavet))->assertForbidden();
        // Isian lengkap dan valid, agar yang menolak adalah otorisasi, bukan validasi.
        $isian = [
            ...$cavet->only(['nik', 'tempat_lahir', 'kategori_id', 'alamat', 'provinsi_id', 'usul_golongan_id', 'riwayat_perjuangan']),
            'nama' => 'Tidak boleh',
            'tanggal_lahir' => $cavet->tanggal_lahir->format('Y-m-d'),
            'jenis_kelamin' => $cavet->jenis_kelamin->value,
        ];
        $this->actingAs($tp2)->put(route('cavet.update', $cavet), $isian)->assertForbidden();
        $this->assertNotSame('Tidak boleh', $cavet->fresh()->nama);
        $unggah()->assertForbidden();
        $this->actingAs($tp2)->get(route('cavet.show', $cavet))->assertOk()
            ->assertDontSee(route('cavet.edit', $cavet))
            ->assertSee('Berkas tidak dapat diubah atau diajukan ulang');
        $this->actingAs($tp2)->get(route('cavet.show', [$cavet, 'tab' => 'dokumen']))->assertOk()
            ->assertDontSee('Unggah dokumen scan');
        $this->assertSame(KodeStatusCavet::DIKEMBALIKAN, $this->kode($cavet));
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
            fn () => $layanan->kembalikan($this->cavetBandung('3273000000002102', KodeStatusCavet::DIAJUKAN_KE_TP1), $tp2, true, 'catatan'),
            // TP-II meneruskan berkas yang sudah DIAJUKAN_KE_TP1.
            fn () => $layanan->teruskanTp2($this->lengkapiCavetUji($this->cavetBandung('3273000000002103', KodeStatusCavet::DIAJUKAN_KE_TP1)), $tp2, true),
            // Status akhir tidak berubah lagi.
            fn () => $layanan->tolak($this->cavetBandung('3273000000002104', KodeStatusCavet::DITOLAK), $tp2, true, 'catatan'),
            fn () => $layanan->kembalikan($this->cavetBandung('3273000000002105', KodeStatusCavet::MS), $tp1, true, 'catatan'),
            // Pusat tidak mengembalikan berkas (BR-05).
            fn () => $layanan->kembalikan($this->cavetBandung('3273000000002106', KodeStatusCavet::DITERUSKAN_KE_PUSAT), $pusat, true, 'catatan'),
            // Mengajukan ulang cavet yang bukan DIKEMBALIKAN.
            fn () => $layanan->ajukanUlang($this->lengkapiCavetUji($this->cavetBandung('3273000000002107')), $tp2),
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

        // Layar TP-II: centang, tiga tombol, dan daftar kekurangan karena dokumen belum ada.
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('verifikasi.show', $draft))->assertOk()
            ->assertSee('Tanda tangan atasan pada berkas fisik sudah ada')
            ->assertSee('Teruskan ke TP-I')
            ->assertSee('Kembalikan ke pemohon')
            ->assertSee('Tolak berkas')
            ->assertSee('Belum dapat diteruskan ke TP-I')
            ->assertSee('Kamis, 24 Desember 2026');

        $this->actingAs($this->pengguna('operator.tp1'))->get(route('verifikasi.show', $diajukan))->assertOk()
            ->assertSee('Teruskan ke Pusat')
            ->assertSee('Kembalikan ke TP-II')
            ->assertSee('Berita acara litring (FV-7)');
    }

    public function test_rangkaian_lengkap_tercatat_di_riwayat(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $cavet = $this->lengkapiCavetUji($this->cavetBandung('3273000000002401'));

        $this->actingAs($tp2)->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1']);
        $this->actingAs($tp1)->post(route('verifikasi.kembalikan', $cavet), ['ttd_atasan' => '1', 'catatan' => 'Perbaiki KK.']);
        $this->actingAs($tp2)->post(route('verifikasi.ajukan-ulang', $cavet));
        $this->actingAs($tp1)->post(route('verifikasi.teruskan', $cavet), [
            'ttd_atasan' => '1',
            'berkas_fv7' => UploadedFile::fake()->create('fv7.pdf', 10, 'application/pdf'),
        ]);

        $this->assertSame(KodeStatusCavet::DITERUSKAN_KE_PUSAT, $this->kode($cavet));
        $urutan = RiwayatStatusCavet::where('cavet_id', $cavet->id)->orderBy('id')->with('statusTujuan')->get()
            ->map(fn ($r) => $r->statusTujuan->kode->value)->all();
        $this->assertSame(['DIAJUKAN_KE_TP1', 'DIKEMBALIKAN', 'DIAJUKAN_KE_TP1', 'DITERUSKAN_KE_PUSAT'], $urutan);

        $this->actingAs($tp2)->get(route('cavet.show', [$cavet, 'tab' => 'riwayat']))->assertOk()
            ->assertSee('Perbaiki KK.')
            ->assertSee('Batas perbaikan: 24 Desember 2026');
    }
}
