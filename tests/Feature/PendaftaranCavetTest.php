<?php

namespace Tests\Feature;

use App\Enums\KodeStatusCavet;
use App\Enums\PeruntukanDokumen;
use App\Models\AhliWarisCavet;
use App\Models\Cavet;
use App\Models\DokumenCavet;
use App\Models\HubunganKeluarga;
use App\Models\JenisDokumen;
use App\Models\JenisVeteran;
use App\Models\Kategori;
use App\Models\Provinsi;
use App\Models\Satuan;
use App\Models\StatusCavet;
use App\Models\Veteran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// Versi 1.3: FR-023 (nomor pendaftaran), FR-024 (golongan otomatis), FR-025 (Cavet Anumerta), FR-027 (NIK), BR-28 sampai BR-33.
class PendaftaranCavetTest extends TestCase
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

    private function isian(array $ubah = []): array
    {
        return [
            'nik' => '3273010101500001',
            'nama' => 'Pejuang Fiktif Satu',
            'tempat_lahir' => 'Kota Contoh',
            'tanggal_lahir' => '1950-01-01',
            'jenis_kelamin' => 'L',
            'kategori_id' => Kategori::where('kode', 'UMUM')->value('id'),
            'alamat' => 'Jalan Fiktif Nomor 1',
            'provinsi_id' => Provinsi::where('nama', 'JAWA BARAT')->value('id'),
            'tanggal_pendaftaran' => '2026-12-10',
            'jenis_veteran_id' => $this->jenis('PKRI'),
            'masa_bakti_tahun' => 4,
            'masa_bakti_bulan' => 0,
            ...$ubah,
        ];
    }

    private function jenis(string $kode): int
    {
        return JenisVeteran::where('kode', $kode)->value('id');
    }

    private function kategori(string $kode): int
    {
        return Kategori::where('kode', $kode)->value('id');
    }

    private function daftar(array $ubah = [], string $username = 'operator.tp2'): Cavet
    {
        $this->actingAs($this->pengguna($username))->post(route('cavet.store'), $this->isian($ubah))->assertSessionHasNoErrors();

        return Cavet::where('nik', $ubah['nik'] ?? '3273010101500001')->latest('id')->firstOrFail();
    }

    private function isianAhliWaris(array $ubah = []): array
    {
        return [
            'nama' => 'Ahli Waris Fiktif',
            'nik' => '3273015505700001',
            'tanggal_lahir' => '1970-05-15',
            'alamat' => 'Alamat fiktif ahli waris',
            'hubungan_keluarga_id' => HubunganKeluarga::where('nama', 'Suami atau istri')->value('id'),
            ...$ubah,
        ];
    }

    public function test_nomor_pendaftaran_berurutan_per_tempat_dan_memakai_kode_wilayah(): void
    {
        $pertama = $this->daftar();
        $kedua = $this->daftar(['nik' => '3273010101500002', 'kategori_id' => $this->kategori('AD')]);
        // PNS memakai kode provinsi domisili, sama seperti Umum (BR-28).
        $ketiga = $this->daftar(['nik' => '3273010101500003', 'kategori_id' => $this->kategori('PNS'), 'tanggal_pendaftaran' => '2026-11-03']);

        $this->assertSame('IX/BANDUNG/001/XII/2026', $pertama->nomor_pendaftaran);
        $this->assertSame('XXI/BANDUNG/002/XII/2026', $kedua->nomor_pendaftaran);
        $this->assertSame('IX/BANDUNG/003/XI/2026', $ketiga->nomor_pendaftaran);

        // Tempat lain punya urutan sendiri, mulai dari 1.
        $bogor = $this->penggunaDiSatuan('operator.tp2', 'TP-II Bogor (contoh)');
        $this->actingAs($bogor)->post(route('cavet.store'), $this->isian(['nik' => '3273010101500004']))->assertSessionHasNoErrors();
        $this->assertSame('IX/BOGOR/001/XII/2026', Cavet::where('nik', '3273010101500004')->value('nomor_pendaftaran'));

        $this->assertSame(3, Satuan::where('nama', 'TP-II Bandung (contoh)')->value('nomor_urut_pendaftaran'));

        // Nomor tampil di daftar dan bisa dicari.
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('cavet.index', ['cari' => 'XXI/BANDUNG']))->assertOk()
            ->assertSee('XXI/BANDUNG/002/XII/2026')
            ->assertDontSee('IX/BANDUNG/001/XII/2026');
    }

    public function test_nomor_urut_tetap_saat_ubah_dan_tidak_dipakai_ulang_setelah_hapus(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $cavet = $this->daftar();

        // Ganti kategori dan tanggal: kode wilayah dan bulan berubah, nomor urut tetap (FR-004).
        $this->actingAs($tp2)->put(route('cavet.update', $cavet), $this->isian(['kategori_id' => $this->kategori('AL'), 'tanggal_pendaftaran' => '2026-10-01']))
            ->assertSessionHasNoErrors();
        $this->assertSame('XXII/BANDUNG/001/X/2026', $cavet->fresh()->nomor_pendaftaran);

        // Draft yang dihapus tidak mengembalikan nomornya.
        $this->actingAs($tp2)->delete(route('cavet.destroy', $cavet));
        $baru = $this->daftar(['nik' => '3273010101500002']);
        $this->assertSame('IX/BANDUNG/002/XII/2026', $baru->nomor_pendaftaran);
    }

    public function test_satuan_tanpa_kode_tempat_tidak_dapat_mendaftarkan(): void
    {
        $this->satuan('TP-II Bandung (contoh)')->update(['kode_pendaftaran' => null]);

        $this->actingAs($this->pengguna('operator.tp2'))->post(route('cavet.store'), $this->isian())
            ->assertSessionHasErrors('nik');
        $this->assertStringContainsString('belum memiliki kode tempat pendaftaran', session('errors')->first('nik'));
        $this->assertSame(0, Cavet::count());
        $this->assertSame(0, Satuan::where('nama', 'TP-II Bandung (contoh)')->value('nomor_urut_pendaftaran'));
    }

    public function test_golongan_dihitung_dari_predikat_dan_masa_bakti(): void
    {
        $kasus = [
            ['PKRI', 4, 0, 'A'],
            ['PKRI', 2, 11, 'C'],
            ['DWIKORA', 1, 6, 'B'],
            ['TRIKORA', 0, 0, 'E'],
            ['PERDAMAIAN', 0, 3, 'A'],
        ];

        foreach ($kasus as $i => [$kodeJenis, $tahun, $bulan, $harapan]) {
            $nik = '32730101015000'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $cavet = $this->daftar([
                'nik' => $nik,
                'jenis_veteran_id' => $this->jenis($kodeJenis),
                'masa_bakti_tahun' => $tahun,
                'masa_bakti_bulan' => $bulan,
                // Perdamaian bukan kategori Umum (BR-32).
                'kategori_id' => $this->kategori($kodeJenis === 'PERDAMAIAN' ? 'AD' : 'UMUM'),
            ]);

            $this->assertSame($this->golonganUji($kodeJenis, $harapan), $cavet->golongan_id, "{$kodeJenis} {$tahun} tahun {$bulan} bulan");
        }
    }

    public function test_masa_bakti_dan_kategori_perdamaian_divalidasi(): void
    {
        $tp2 = $this->pengguna('operator.tp2');

        $this->actingAs($tp2)->post(route('cavet.store'), $this->isian(['masa_bakti_tahun' => '', 'masa_bakti_bulan' => '']))
            ->assertSessionHasErrors(['masa_bakti_tahun' => 'Masa bakti wajib diisi untuk predikat Pejuang Kemerdekaan RI.']);

        $this->actingAs($tp2)->post(route('cavet.store'), $this->isian(['masa_bakti_tahun' => 0, 'masa_bakti_bulan' => 5]))
            ->assertSessionHasErrors(['masa_bakti_tahun' => 'Masa bakti belum mencapai golongan terendah predikat Pejuang Kemerdekaan RI (minimal 6 bulan).']);

        $this->actingAs($tp2)->post(route('cavet.store'), $this->isian(['masa_bakti_bulan' => 12]))
            ->assertSessionHasErrors(['masa_bakti_bulan' => 'Bulan masa bakti bernilai 0 sampai 11.']);

        $this->actingAs($tp2)->post(route('cavet.store'), $this->isian(['jenis_veteran_id' => $this->jenis('PERDAMAIAN')]))
            ->assertSessionHasErrors('kategori_id');

        $this->actingAs($tp2)->post(route('cavet.store'), $this->isian(['tanggal_pendaftaran' => '2026-12-18']))
            ->assertSessionHasErrors(['tanggal_pendaftaran' => 'Tanggal pendaftaran tidak boleh setelah hari ini.']);

        $this->assertSame(0, Cavet::count());
    }

    public function test_nik_tidak_cocok_memberi_peringatan_dan_mewajibkan_surat_dukcapil(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        // NIK menunjukkan 01-01-50, tanggal lahir 17-08-1950. Tetap tersimpan (BR-31).
        $cavet = $this->daftar(['tanggal_lahir' => '1950-08-17']);
        $this->assertFalse($cavet->nikCocok());

        $this->actingAs($tp2)->get(route('cavet.show', $cavet))->assertOk()
            ->assertSee('NIK tidak cocok dengan tanggal lahir.')
            ->assertSee('Surat keterangan Dukcapil wajib diunggah sebelum berkas diteruskan.');

        // Lengkapi bagian A saja: Teruskan ditolak karena surat Dukcapil belum ada.
        $cavet->update(['riwayat_perjuangan' => 'Riwayat perjuangan fiktif.']);
        JenisDokumen::where('peruntukan', PeruntukanDokumen::CAVET)->where('wajib', true)->pluck('id')
            ->each(fn ($id) => $this->dokumenFiktif($cavet, $id));

        $this->actingAs($tp2)->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1'])
            ->assertSessionHasErrors('kelengkapan');
        $this->assertStringContainsString(JenisDokumen::NAMA_DUKCAPIL, implode(' ', session('errors')->get('kelengkapan')));

        $this->dokumenFiktif($cavet, JenisDokumen::where('nama', JenisDokumen::NAMA_DUKCAPIL)->value('id'));
        $this->actingAs($tp2)->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(KodeStatusCavet::DIAJUKAN_KE_TP1, $cavet->fresh()->status->kode);

        // Perempuan: hari pada NIK ditambah 40.
        $perempuan = $this->daftar(['nik' => '3273014101500002', 'jenis_kelamin' => 'P']);
        $this->assertTrue($perempuan->nikCocok());
        $this->actingAs($tp2)->get(route('cavet.show', $perempuan))->assertDontSee('NIK tidak cocok dengan tanggal lahir.');
    }

    public function test_cavet_anumerta_dengan_ahli_waris_dan_dokumen_bagian_c_sampai_ms(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $tp1 = $this->pengguna('operator.tp1');
        $pusat = $this->pengguna('admin.pusat');

        // Anumerta tidak membutuhkan masa bakti (FR-003).
        $cavet = $this->daftar([
            'jenis_veteran_id' => $this->jenis('ANUMERTA_DWIKORA'),
            'masa_bakti_tahun' => '',
            'masa_bakti_bulan' => '',
            'tanggal_meninggal' => '1990-05-01',
            'riwayat_perjuangan' => 'Riwayat perjuangan fiktif.',
        ]);
        $this->assertSame($this->golonganUji('ANUMERTA_DWIKORA', 'A'), $cavet->golongan_id);
        $this->assertSame('1990-05-01', $cavet->tanggal_meninggal->toDateString());

        // NIK ahli waris tidak boleh sama dengan NIK pejuang.
        $this->actingAs($tp2)->post(route('cavet.ahli-waris.store', $cavet), $this->isianAhliWaris(['nik' => $cavet->nik]))
            ->assertSessionHasErrors('nik');

        $this->actingAs($tp2)->post(route('cavet.ahli-waris.store', $cavet), $this->isianAhliWaris())
            ->assertSessionHas('berhasil', 'Ahli waris Ahli Waris Fiktif ditambahkan.');
        $this->assertSame(1, AhliWarisCavet::where('cavet_id', $cavet->id)->count());

        // Bagian A saja belum cukup: bagian C wajib untuk Anumerta.
        JenisDokumen::where('peruntukan', PeruntukanDokumen::CAVET)->where('wajib', true)->pluck('id')
            ->each(fn ($id) => $this->dokumenFiktif($cavet, $id));
        $this->actingAs($tp2)->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1'])->assertSessionHasErrors('kelengkapan');
        $this->assertStringContainsString('Fotokopi KTP ahli waris', implode(' ', session('errors')->get('kelengkapan')));

        JenisDokumen::where('peruntukan', PeruntukanDokumen::CAVET_ANUMERTA)->where('wajib', true)->pluck('id')
            ->each(fn ($id) => $this->dokumenFiktif($cavet, $id));
        $this->actingAs($tp2)->post(route('verifikasi.teruskan', $cavet), ['ttd_atasan' => '1'])->assertSessionHasNoErrors();

        // Langsung lompat ke tahap Pusat: alur TP-I sudah diuji di tempat lain.
        $cavet->update(['status_cavet_id' => StatusCavet::idDari(KodeStatusCavet::MENUNGGU_PENETAPAN)]);

        $this->actingAs($pusat)->get(route('penetapan.show', $cavet))->assertOk()
            ->assertSee('(tidak wajib untuk Anumerta)')
            ->assertSee('Ahli Waris Fiktif');
        $this->actingAs($pusat)->post(route('penetapan.store', $cavet), [
            'hasil' => 'MS',
            'tanggal_sidang' => '2026-12-16',
            'nomor_berita_acara' => 'BA/ANUMERTA/2026',
        ])->assertSessionHasNoErrors();

        // MS: NPV terbit, veteran langsung tercatat meninggal (FR-025, BR-20).
        $veteran = Veteran::where('cavet_id', $cavet->id)->sole();
        $this->assertFalse($veteran->hidup);
        $this->assertSame('1990-05-01', $veteran->tanggal_meninggal->toDateString());

        $this->actingAs($tp2)->get(route('veteran.show', $veteran))->assertOk()
            ->assertSee('Ahli Waris Fiktif')
            ->assertSee('Menunggu KEP');

        // Ahli warisnya sudah tercatat, jadi pengajuan ahli waris tidak dapat dibuat (BR-21).
        $this->actingAs($tp2)->post(route('ahli-waris.store'), [...$this->isianAhliWaris(['nik' => '3273015505700009']), 'veteran_id' => $veteran->id])
            ->assertSessionHasErrors('veteran_id');

        // Dashboard menghitungnya pada kelompok Anumerta.
        $this->actingAs($pusat)->get(route('dashboard'))->assertOk()->assertViewHas('ringkasan', fn ($r) => $r['ANUMERTA'] === 1);
        $this->actingAs($tp1)->get(route('veteran.index', ['jenis' => 'ANUMERTA']))->assertOk()->assertSee($veteran->npv_tampil);
    }

    public function test_aturan_ahli_waris_cavet_anumerta(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $orangTua = HubunganKeluarga::where('nama', HubunganKeluarga::NAMA_ORANG_TUA)->value('id');

        // Bukan Anumerta: ahli waris ditolak.
        $biasa = $this->daftar();
        $this->actingAs($tp2)->post(route('cavet.ahli-waris.store', $biasa), $this->isianAhliWaris())
            ->assertSessionHasErrors(['nik' => 'Ahli waris hanya diisi untuk cavet berpredikat Anumerta.']);

        // Anumerta PKRI tidak boleh orang tua (Pasal 8, BR-30), Anumerta lain boleh.
        $pkri = $this->daftar(['nik' => '3273010101500002', 'jenis_veteran_id' => $this->jenis('ANUMERTA_PKRI'), 'masa_bakti_tahun' => '', 'masa_bakti_bulan' => '']);
        $this->actingAs($tp2)->post(route('cavet.ahli-waris.store', $pkri), $this->isianAhliWaris(['hubungan_keluarga_id' => $orangTua]))
            ->assertSessionHasErrors('hubungan_keluarga_id');

        $seroja = $this->daftar(['nik' => '3273010101500003', 'jenis_veteran_id' => $this->jenis('ANUMERTA_SEROJA'), 'masa_bakti_tahun' => '', 'masa_bakti_bulan' => '']);
        $this->actingAs($tp2)->post(route('cavet.ahli-waris.store', $seroja), $this->isianAhliWaris(['hubungan_keluarga_id' => $orangTua]))
            ->assertSessionHasNoErrors();

        // NIK sama dua kali ditolak.
        $this->actingAs($tp2)->post(route('cavet.ahli-waris.store', $seroja), $this->isianAhliWaris())
            ->assertSessionHasErrors(['nik' => 'Ahli waris dengan NIK ini sudah ada di cavet.']);

        // Lepas ahli waris, hanya dari cavet yang sama.
        $baris = AhliWarisCavet::where('cavet_id', $seroja->id)->sole();
        $this->actingAs($tp2)->delete(route('cavet.ahli-waris.destroy', [$pkri, $baris]))->assertNotFound();
        $this->actingAs($tp2)->delete(route('cavet.ahli-waris.destroy', [$seroja, $baris]))->assertSessionHas('berhasil');
        $this->assertSame(0, AhliWarisCavet::count());

        // TP-II satuan lain tidak bisa menambah.
        $bogor = $this->penggunaDiSatuan('operator.tp2', 'TP-II Bogor (contoh)');
        $this->actingAs($bogor)->post(route('cavet.ahli-waris.store', $seroja), $this->isianAhliWaris())->assertForbidden();

        // Predikat diganti dari Anumerta: ahli waris dilepas dan tanggal meninggal dikosongkan.
        $this->actingAs($tp2)->post(route('cavet.ahli-waris.store', $seroja), $this->isianAhliWaris())->assertSessionHasNoErrors();
        $this->actingAs($tp2)->put(route('cavet.update', $seroja), $this->isian(['nik' => $seroja->nik, 'tanggal_meninggal' => '1990-01-01']))
            ->assertSessionHasNoErrors();
        $this->assertSame(0, AhliWarisCavet::where('cavet_id', $seroja->id)->count());
        $this->assertNull($seroja->fresh()->tanggal_meninggal);
    }

    private function dokumenFiktif(Cavet $cavet, int $idJenis): void
    {
        DokumenCavet::create([
            'cavet_id' => $cavet->id,
            'jenis_dokumen_id' => $idJenis,
            'nama_file' => 'fiktif.pdf',
            'path' => "cavet/{$cavet->id}/fiktif-{$idJenis}.pdf",
            'mime_type' => 'application/pdf',
            'ukuran' => 1024,
        ]);
    }
}
