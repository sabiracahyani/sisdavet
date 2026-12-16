<?php

namespace Tests\Feature;

use App\Enums\KodeStatusPengajuan;
use App\Enums\PeruntukanDokumen;
use App\Models\DokumenPengajuan;
use App\Models\HubunganKeluarga;
use App\Models\JenisDokumen;
use App\Models\PengajuanAhliWaris;
use App\Models\RiwayatStatusPengajuan;
use App\Models\StatusPengajuan;
use App\Models\VerifikasiPengajuan;
use App\Models\Veteran;
use App\Services\PengajuanAhliWarisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// FR-018 sampai FR-022, BR-08, BR-21, BR-22, keputusan D-5, skenario SC-03.
class AhliWarisTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('sisdavet.disk_dokumen'));
    }

    /** Isian ahli waris fiktif. */
    private function isian(string $nik, array $tambahan = []): array
    {
        return [
            'nama' => 'Ahli Waris Fiktif '.substr($nik, -3),
            'nik' => $nik,
            'tanggal_lahir' => '1980-05-01',
            'alamat' => 'Alamat fiktif ahli waris',
            'hubungan_keluarga_id' => HubunganKeluarga::value('id'),
            ...$tambahan,
        ];
    }

    private function veteranBandung(string $nik = '3273000000006001', string $npv = '09000101'): Veteran
    {
        return $this->buatVeteranUji($this->satuan('TP-II Bandung (contoh)'), $nik, $npv);
    }

    /** Pengajuan DRAFT yang sudah lengkap: tanggal meninggal, satu ahli waris, dan baris dokumen wajib tanpa berkas fisik. */
    private function pengajuanLengkap(Veteran $veteran): PengajuanAhliWaris
    {
        $pengajuan = app(PengajuanAhliWarisService::class)->buat(
            $this->pengguna('operator.tp2'),
            $veteran,
            $this->isian('3273000000009'.substr($veteran->npv, -3), ['tanggal_meninggal' => '2026-11-01']),
        );

        JenisDokumen::where('peruntukan', PeruntukanDokumen::AHLI_WARIS)->where('wajib', true)->pluck('id')
            ->each(fn ($id) => DokumenPengajuan::create([
                'pengajuan_ahli_waris_id' => $pengajuan->id,
                'jenis_dokumen_id' => $id,
                'nama_file' => 'fiktif.pdf',
                'path' => "pengajuan/{$pengajuan->id}/fiktif-{$id}.pdf",
                'mime_type' => 'application/pdf',
                'ukuran' => 1024,
            ]));

        return $pengajuan;
    }

    private function aturStatus(PengajuanAhliWaris $pengajuan, KodeStatusPengajuan $kode): void
    {
        $asal = $pengajuan->status_pengajuan_id;
        $tujuan = StatusPengajuan::idDari($kode);
        $pengajuan->update(['status_pengajuan_id' => $tujuan]);
        RiwayatStatusPengajuan::create([
            'pengajuan_ahli_waris_id' => $pengajuan->id,
            'status_asal_id' => $asal,
            'status_tujuan_id' => $tujuan,
            'pengguna_id' => $this->pengguna('operator.tp2')->id,
            'catatan' => 'Catatan fiktif.',
        ]);
    }

    public function test_sc03_pengajuan_sampai_disetujui_dan_veteran_tercatat_meninggal(): void
    {
        $veteran = $this->veteranBandung();
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $pusat = $this->pengguna('admin.pusat');

        // TP-II mencari veteran lalu membuat draft.
        $this->actingAs($tp2)->get(route('ahli-waris.create', ['cari' => '09.000.101']))->assertOk()->assertSee($veteran->cavet->nama);
        $this->actingAs($tp2)->post(route('ahli-waris.store'), [
            'veteran_id' => $veteran->id,
            'tanggal_meninggal' => '2026-11-15',
            ...$this->isian('3273000000007001'),
        ])->assertRedirect();

        $pengajuan = PengajuanAhliWaris::where('veteran_id', $veteran->id)->firstOrFail();
        $this->assertSame(KodeStatusPengajuan::DRAFT, $pengajuan->status->kode);
        // D-5: data veteran belum berubah selama pengajuan diproses.
        $this->assertTrue($veteran->fresh()->hidup);

        // Ahli waris kedua dan dokumen wajib.
        $this->actingAs($tp2)->post(route('ahli-waris.pewaris.store', $pengajuan), $this->isian('3273000000007002'))->assertRedirect();
        JenisDokumen::where('peruntukan', PeruntukanDokumen::AHLI_WARIS)->where('wajib', true)->pluck('id')
            ->each(fn ($id) => $this->actingAs($tp2)->post(route('ahli-waris.dokumen.store', $pengajuan), [
                'jenis_dokumen_id' => $id,
                'berkas' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])->assertRedirect()->assertSessionHasNoErrors());

        // Verifikasi berjenjang.
        $this->actingAs($tp2)->post(route('ahli-waris.verifikasi.teruskan', $pengajuan), ['ttd_atasan' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($tp1)->post(route('ahli-waris.verifikasi.teruskan', $pengajuan), ['ttd_atasan' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($pusat)->get(route('ahli-waris.penetapan.index'))->assertSee($veteran->cavet->nama);
        $this->actingAs($pusat)->post(route('ahli-waris.penetapan.store', $pengajuan), ['hasil' => 'DISETUJUI'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('berhasil');

        $pengajuan->refresh();
        $this->assertSame(KodeStatusPengajuan::DISETUJUI, $pengajuan->status->kode);
        $veteran->refresh();
        $this->assertFalse($veteran->hidup);
        $this->assertSame('2026-11-15', $veteran->tanggal_meninggal->format('Y-m-d'));

        // Riwayat lengkap, satu baris per perpindahan, dengan pelaku.
        $riwayat = $pengajuan->riwayatStatus()->with('statusTujuan', 'pengguna')->orderBy('id')->get();
        $this->assertSame(
            ['DRAFT', 'DIAJUKAN_KE_TP1', 'DITERUSKAN_KE_PUSAT', 'DISETUJUI'],
            $riwayat->map(fn ($r) => $r->statusTujuan->kode->value)->all(),
        );
        $this->assertSame(['operator.tp2', 'operator.tp2', 'operator.tp1', 'admin.pusat'], $riwayat->pluck('pengguna.username')->all());
        $this->assertSame(2, VerifikasiPengajuan::where('pengajuan_ahli_waris_id', $pengajuan->id)->where('ttd_atasan', true)->count());

        // Ahli waris tercatat pada data veteran.
        $this->actingAs($tp2)->get(route('veteran.show', $veteran))->assertOk()
            ->assertSee('Ahli Waris Fiktif 001')
            ->assertSee('Ahli Waris Fiktif 002')
            ->assertSee('Meninggal');
    }

    public function test_pengajuan_aktif_ganda_ditolak_dan_boleh_lagi_setelah_ditolak(): void
    {
        $veteran = $this->veteranBandung();
        $tp2 = $this->pengguna('operator.tp2');
        $pengajuan = $this->pengajuanLengkap($veteran);

        $this->actingAs($tp2)->from(route('ahli-waris.create', ['veteran' => $veteran->id]))
            ->post(route('ahli-waris.store'), ['veteran_id' => $veteran->id, ...$this->isian('3273000000007101')])
            ->assertSessionHasErrors('veteran_id');
        $this->assertSame(1, PengajuanAhliWaris::where('veteran_id', $veteran->id)->count());

        $this->actingAs($tp2)->get(route('ahli-waris.create', ['veteran' => $veteran->id]))
            ->assertSee('sudah memiliki pengajuan ahli waris berstatus Draft');

        // Temuan uji T-03: hasil pencarian tidak menawarkan Pilih, tetapi status dan tautan ke pengajuan.
        $pilih = route('ahli-waris.create', ['veteran' => $veteran->id]);
        $this->actingAs($tp2)->get(route('ahli-waris.create', ['cari' => $veteran->npv]))->assertOk()
            ->assertSee('Sudah diajukan')
            ->assertSee(route('ahli-waris.show', $pengajuan))
            ->assertDontSee($pilih);

        // Setelah ditolak, pengajuan baru boleh dibuat.
        $this->aturStatus($pengajuan, KodeStatusPengajuan::DITOLAK);
        $this->actingAs($tp2)->get(route('ahli-waris.create', ['cari' => $veteran->npv]))->assertOk()
            ->assertSee($pilih)
            ->assertDontSee('Sudah diajukan');
        $this->actingAs($tp2)->post(route('ahli-waris.store'), ['veteran_id' => $veteran->id, ...$this->isian('3273000000007102')])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, PengajuanAhliWaris::where('veteran_id', $veteran->id)->count());
    }

    // Temuan uji black box BB-77: lewat rute tambah ahli waris, Policy sudah memuat veteran.cavet tanpa kolom nik
    // sehingga pemeriksaan NIK sama dengan veteran terlewati.
    public function test_nik_ahli_waris_tidak_boleh_sama_dengan_nik_veteran(): void
    {
        $veteran = $this->veteranBandung();
        $tp2 = $this->pengguna('operator.tp2');

        $this->actingAs($tp2)->from(route('ahli-waris.create', ['veteran' => $veteran->id]))
            ->post(route('ahli-waris.store'), ['veteran_id' => $veteran->id, ...$this->isian($veteran->cavet->nik)])
            ->assertSessionHasErrors(['nik' => 'NIK ahli waris tidak boleh sama dengan NIK veteran.']);
        $this->assertSame(0, PengajuanAhliWaris::where('veteran_id', $veteran->id)->count());

        $pengajuan = $this->pengajuanLengkap($veteran);
        $this->actingAs($tp2)->from(route('ahli-waris.show', $pengajuan))
            ->post(route('ahli-waris.pewaris.store', $pengajuan), $this->isian($veteran->cavet->nik))
            ->assertSessionHasErrors(['nik' => 'NIK ahli waris tidak boleh sama dengan NIK veteran.']);
        $this->assertSame(1, $pengajuan->detail()->count());
    }

    // Temuan uji manual T-05: kolom NIK ahli waris dibatasi 16 karakter seperti NIK cavet.
    public function test_kolom_nik_ahli_waris_dibatasi_16_karakter(): void
    {
        $veteran = $this->veteranBandung();
        $tp2 = $this->pengguna('operator.tp2');
        $pengajuan = $this->pengajuanLengkap($veteran);

        foreach ([route('ahli-waris.create', ['veteran' => $this->veteranBandung('3273000000006002', '09000102')->id]), route('ahli-waris.show', $pengajuan)] as $alamat) {
            $html = $this->actingAs($tp2)->get($alamat)->assertOk()->getContent();
            $this->assertSame(1, preg_match('/<input[^>]*name="nik"[^>]*>/', $html, $tag), $alamat);
            $this->assertStringContainsString('maxlength="16"', $tag[0], $alamat);
        }

        // Server tetap menolak NIK yang lebih panjang bila batas di browser dilewati.
        $this->actingAs($tp2)->from(route('ahli-waris.show', $pengajuan))
            ->post(route('ahli-waris.pewaris.store', $pengajuan), $this->isian('32730000000072011'))
            ->assertSessionHasErrors(['nik' => 'NIK harus 16 digit angka.']);
    }

    public function test_akses_di_luar_cakupan_satuan_ditolak(): void
    {
        $surabaya = $this->buatVeteranUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000006001', '12000101');
        $pengajuan = app(PengajuanAhliWarisService::class)->buat(
            $this->penggunaDiSatuan('operator.tp2', 'TP-II Surabaya (contoh)'),
            $surabaya,
            $this->isian('3578000000007001'),
        );
        $dokumen = DokumenPengajuan::create([
            'pengajuan_ahli_waris_id' => $pengajuan->id,
            'jenis_dokumen_id' => JenisDokumen::where('peruntukan', PeruntukanDokumen::AHLI_WARIS)->value('id'),
            'nama_file' => 'fiktif.pdf', 'path' => 'pengajuan/fiktif.pdf', 'mime_type' => 'application/pdf', 'ukuran' => 10,
        ]);

        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');

        $this->actingAs($tp2)->get(route('ahli-waris.create', ['veteran' => $surabaya->id]))->assertForbidden();
        $this->actingAs($tp2)->post(route('ahli-waris.store'), ['veteran_id' => $surabaya->id, ...$this->isian('3578000000007002')])->assertForbidden();
        $this->actingAs($tp2)->get(route('ahli-waris.show', $pengajuan))->assertForbidden();
        $this->actingAs($tp1)->get(route('ahli-waris.show', $pengajuan))->assertForbidden();
        $this->actingAs($tp2)->get(route('ahli-waris.dokumen.unduh', [$pengajuan, $dokumen]))->assertForbidden();
        $this->actingAs($tp2)->post(route('ahli-waris.verifikasi.teruskan', $pengajuan), ['ttd_atasan' => '1'])->assertForbidden();
        $this->actingAs($tp2)->get(route('ahli-waris.verifikasi.index'))->assertDontSee($surabaya->cavet->nama);

        // TP-I tidak boleh membuat pengajuan sama sekali, Pusat melihat semuanya.
        $this->actingAs($tp1)->get(route('ahli-waris.create'))->assertForbidden();
        $this->actingAs($this->pengguna('admin.pusat'))->get(route('ahli-waris.show', $pengajuan))->assertOk();
    }

    public function test_transisi_di_luar_matriks_ditolak(): void
    {
        $pengajuan = $this->pengajuanLengkap($this->veteranBandung());
        $pusat = $this->pengguna('admin.pusat');
        $jumlahRiwayat = $pengajuan->riwayatStatus()->count();

        // Pusat tidak boleh mencatat hasil untuk DRAFT, baik lewat rute maupun langsung lewat service.
        $this->actingAs($pusat)->post(route('ahli-waris.penetapan.store', $pengajuan), ['hasil' => 'DISETUJUI'])->assertForbidden();
        try {
            app(PengajuanAhliWarisService::class)->ubahStatus($pengajuan, $pusat, KodeStatusPengajuan::DISETUJUI);
            $this->fail('Transisi DRAFT ke DISETUJUI seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // TP-I tidak boleh meneruskan DRAFT. TP-II tidak boleh langsung ke DITERUSKAN_KE_PUSAT.
        $this->actingAs($this->pengguna('operator.tp1'))
            ->post(route('ahli-waris.verifikasi.teruskan', $pengajuan), ['ttd_atasan' => '1'])->assertForbidden();
        $this->expectException(ValidationException::class);
        try {
            app(PengajuanAhliWarisService::class)->ubahStatus($pengajuan, $this->pengguna('operator.tp2'), KodeStatusPengajuan::DITERUSKAN_KE_PUSAT);
        } finally {
            $this->assertSame(KodeStatusPengajuan::DRAFT, $pengajuan->fresh()->status->kode);
            $this->assertSame($jumlahRiwayat, $pengajuan->riwayatStatus()->count());
        }
    }

    public function test_teruskan_tp2_butuh_ttd_dan_kelengkapan(): void
    {
        $veteran = $this->veteranBandung();
        $tp2 = $this->pengguna('operator.tp2');
        $pengajuan = app(PengajuanAhliWarisService::class)->buat($tp2, $veteran, $this->isian('3273000000007201'));

        $this->actingAs($tp2)->post(route('ahli-waris.verifikasi.teruskan', $pengajuan), ['ttd_atasan' => '0'])
            ->assertSessionHasErrors('ttd_atasan');
        $this->actingAs($tp2)->post(route('ahli-waris.verifikasi.teruskan', $pengajuan), ['ttd_atasan' => '1'])
            ->assertSessionHasErrors('kelengkapan');

        $galat = session('errors')->get('kelengkapan');
        $this->assertContains('Tanggal meninggal veteran belum diisi.', $galat);
        $this->assertStringStartsWith('Dokumen wajib belum diunggah:', end($galat));
        $this->assertSame(KodeStatusPengajuan::DRAFT, $pengajuan->fresh()->status->kode);
    }

    // BR-03: pengajuan yang salah ditolak TP-I, lalu TP-II mengajukannya kembali sebagai pengajuan baru.
    public function test_pengajuan_ditolak_diajukan_kembali_sebagai_pengajuan_baru(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $veteran = $this->veteranBandung();
        $lama = $this->pengajuanLengkap($veteran);
        $this->aturStatus($lama, KodeStatusPengajuan::DIAJUKAN_KE_TP1);

        // Rute kembalikan dan ajukan ulang sudah tidak ada (revisi PRD 1.2).
        $this->actingAs($tp1)->post("/ahli-waris/verifikasi/{$lama->id}/kembalikan", ['ttd_atasan' => '1', 'catatan' => 'x'])
            ->assertNotFound();
        $this->actingAs($tp2)->post("/ahli-waris/verifikasi/{$lama->id}/ajukan-ulang")->assertNotFound();

        // Tolak wajib centang dan catatan.
        $this->actingAs($tp1)->post(route('ahli-waris.verifikasi.tolak', $lama), ['catatan' => 'KK kurang jelas.'])
            ->assertSessionHasErrors('ttd_atasan');
        $this->actingAs($tp1)->post(route('ahli-waris.verifikasi.tolak', $lama), ['ttd_atasan' => '1', 'catatan' => 'KK kurang jelas.'])
            ->assertSessionHas('berhasil', "Pengajuan ahli waris {$veteran->cavet->nama} ditolak. TP-II dapat mengajukannya kembali sebagai pengajuan baru.");
        $this->assertSame(KodeStatusPengajuan::DITOLAK, $lama->fresh()->status->kode);

        // Pengajuan DITOLAK baca saja, dengan catatan dan tautan pengajuan baru untuk veteran yang sama.
        $this->actingAs($tp2)->get(route('ahli-waris.show', $lama))->assertOk()
            ->assertSee('Pengajuan ini ditolak dan tidak dapat diubah.')
            ->assertSee('KK kurang jelas.')
            ->assertSee(route('ahli-waris.create', ['veteran' => $veteran->id]), false)
            ->assertDontSee('Ubah tanggal meninggal');
        $this->actingAs($tp2)->put(route('ahli-waris.update', $lama), ['tanggal_meninggal' => '2026-11-02'])->assertForbidden();
        $this->actingAs($tp2)->post(route('ahli-waris.pewaris.store', $lama), $this->isian('3273000000007202'))->assertForbidden();

        // Pengajuan baru untuk veteran yang sama diterima sebagai DRAFT (BR-21: DITOLAK bukan pengajuan aktif).
        $baru = app(PengajuanAhliWarisService::class)->buat($tp2, $veteran, $this->isian('3273000000007201'));
        $this->assertSame(KodeStatusPengajuan::DRAFT, $baru->fresh()->status->kode);
        $this->assertSame(KodeStatusPengajuan::DITOLAK, $lama->fresh()->status->kode);
    }

    // Pengajuan yang sudah diteruskan tidak dapat diubah TP-II lagi (hanya DRAFT, FR-018).
    public function test_ubah_pengajuan_hanya_selama_draft(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $pengajuan = $this->pengajuanLengkap($this->veteranBandung());
        $this->aturStatus($pengajuan, KodeStatusPengajuan::DIAJUKAN_KE_TP1);

        $this->actingAs($tp2)->put(route('ahli-waris.update', $pengajuan), ['tanggal_meninggal' => '2026-11-02'])->assertForbidden();
        $this->actingAs($tp2)->post(route('ahli-waris.pewaris.store', $pengajuan), $this->isian('3273000000007202'))->assertForbidden();
        $this->actingAs($tp2)->post(route('ahli-waris.dokumen.store', $pengajuan), [
            'jenis_dokumen_id' => JenisDokumen::where('peruntukan', PeruntukanDokumen::AHLI_WARIS)->value('id'),
            'berkas' => UploadedFile::fake()->create('kk.pdf', 50, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_tolak_pusat_tidak_mengubah_veteran_dan_alasan_hanya_terlihat_pusat(): void
    {
        $veteran = $this->veteranBandung();
        $pengajuan = $this->pengajuanLengkap($veteran);
        $this->aturStatus($pengajuan, KodeStatusPengajuan::DITERUSKAN_KE_PUSAT);
        $pusat = $this->pengguna('admin.pusat');

        $this->actingAs($pusat)->post(route('ahli-waris.penetapan.store', $pengajuan), ['hasil' => 'DITOLAK'])
            ->assertSessionHasErrors('alasan');
        $this->actingAs($pusat)->post(route('ahli-waris.penetapan.store', $pengajuan), ['hasil' => 'DITOLAK', 'alasan' => 'Alasan rahasia fiktif.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(KodeStatusPengajuan::DITOLAK, $pengajuan->fresh()->status->kode);
        $this->assertTrue($veteran->fresh()->hidup);
        $this->assertNull($veteran->fresh()->tanggal_meninggal);
        $this->assertNull($pengajuan->riwayatTerakhir()->value('catatan'));

        $this->actingAs($pusat)->get(route('ahli-waris.show', $pengajuan))->assertSee('Alasan rahasia fiktif.');
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('ahli-waris.show', $pengajuan))->assertOk()->assertDontSee('Alasan rahasia fiktif.');
        $this->actingAs($this->pengguna('operator.tp1'))->get(route('ahli-waris.show', $pengajuan))->assertOk()->assertDontSee('Alasan rahasia fiktif.');
    }

    public function test_ringkasan_pengajuan_mengikuti_cakupan(): void
    {
        $this->pengajuanLengkap($this->veteranBandung('3273000000006101', '09000201'));
        $setuju = $this->pengajuanLengkap($this->veteranBandung('3273000000006102', '09000202'));
        $this->aturStatus($setuju, KodeStatusPengajuan::DISETUJUI);
        $tolak = $this->pengajuanLengkap($this->veteranBandung('3273000000006103', '09000203'));
        $this->aturStatus($tolak, KodeStatusPengajuan::DITOLAK);

        // Satu pengajuan di Surabaya, di luar cakupan TP-II Bandung dan TP-I Jawa Barat.
        $surabaya = $this->buatVeteranUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000006104', '09000204');
        PengajuanAhliWaris::create(['veteran_id' => $surabaya->id, 'status_pengajuan_id' => StatusPengajuan::idDari(KodeStatusPengajuan::DITERUSKAN_KE_PUSAT)]);

        $ringkasanTp = ['total' => 3, 'disetujui' => 1, 'ditolak' => 1, 'proses' => 1];
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('ahli-waris.verifikasi.index'))->assertOk()
            ->assertViewHas('ringkasan', $ringkasanTp)
            ->assertSee('Total pengajuan');
        $this->actingAs($this->pengguna('operator.tp1'))->get(route('ahli-waris.verifikasi.index'))
            ->assertViewHas('ringkasan', $ringkasanTp);
        $this->actingAs($this->pengguna('admin.pusat'))->get(route('ahli-waris.penetapan.index'))
            ->assertViewHas('ringkasan', ['total' => 4, 'disetujui' => 1, 'ditolak' => 1, 'proses' => 2]);
    }
}
