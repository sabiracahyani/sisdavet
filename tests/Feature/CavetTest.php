<?php

namespace Tests\Feature;

use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\JenisVeteran;
use App\Models\Kategori;
use App\Models\Provinsi;
use App\Models\RiwayatStatusCavet;
use App\Models\StatusCavet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// FR-003, FR-004, FR-005, FR-008, BR-09, BR-10, BR-11.
class CavetTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    private function isianValid(array $ubah = []): array
    {
        return [
            'nik' => '3273010101500001',
            'nama' => 'Pejuang Fiktif Satu',
            'tempat_lahir' => 'Kota Contoh',
            // NIK 3273010101500001 memuat tanggal lahir 01-01-50, cocok dengan isian (FR-027).
            'tanggal_lahir' => '1950-01-01',
            'jenis_kelamin' => 'L',
            'kategori_id' => Kategori::where('kode', 'UMUM')->value('id'),
            'alamat' => 'Jalan Fiktif Nomor 1',
            'provinsi_id' => Provinsi::where('nama', 'JAWA BARAT')->value('id'),
            'tanggal_pendaftaran' => '2026-12-10',
            'jenis_veteran_id' => JenisVeteran::where('kode', 'PKRI')->value('id'),
            'masa_bakti_tahun' => 4,
            'masa_bakti_bulan' => 0,
            ...$ubah,
        ];
    }

    public function test_tp2_menyimpan_cavet_sebagai_draft_dengan_satu_baris_riwayat(): void
    {
        $tp2 = $this->pengguna('operator.tp2');

        $respons = $this->actingAs($tp2)->post(route('cavet.store'), $this->isianValid());

        $cavet = Cavet::where('nik', '3273010101500001')->firstOrFail();
        $respons->assertRedirect(route('cavet.show', [$cavet, 'tab' => 'dokumen']))
            ->assertSessionHas('berhasil');

        $this->assertSame(KodeStatusCavet::DRAFT, $cavet->status->kode);
        $this->assertSame($tp2->satuan_id, $cavet->satuan_id);

        $riwayat = RiwayatStatusCavet::where('cavet_id', $cavet->id)->get();
        $this->assertCount(1, $riwayat);
        $this->assertNull($riwayat[0]->status_asal_id);
        $this->assertSame(StatusCavet::idDari(KodeStatusCavet::DRAFT), $riwayat[0]->status_tujuan_id);
        $this->assertSame($tp2->id, $riwayat[0]->pengguna_id);
    }

    public function test_isian_wajib_kosong_ditolak_dengan_pesan_per_isian(): void
    {
        $this->actingAs($this->pengguna('operator.tp2'))
            ->post(route('cavet.store'), [])
            ->assertSessionHasErrors([
                'nik' => 'NIK wajib diisi.',
                'nama' => 'Nama lengkap wajib diisi.',
                'tempat_lahir' => 'Tempat lahir wajib diisi.',
                'tanggal_lahir' => 'Tanggal lahir wajib diisi.',
                'jenis_kelamin' => 'Jenis kelamin wajib diisi.',
                'kategori_id' => 'Kategori pemohon wajib diisi.',
                'alamat' => 'Alamat wajib diisi.',
                'provinsi_id' => 'Provinsi domisili wajib diisi.',
                'tanggal_pendaftaran' => 'Tanggal pendaftaran wajib diisi.',
                'jenis_veteran_id' => 'Predikat wajib diisi.',
            ]);

        $this->assertSame(0, Cavet::count());
    }

    public function test_format_nik_salah_ditolak(): void
    {
        $tp2 = $this->pengguna('operator.tp2');

        foreach (['12345', '327301010150000A', '32730101015000011'] as $nikSalah) {
            $this->actingAs($tp2)
                ->post(route('cavet.store'), $this->isianValid(['nik' => $nikSalah]))
                ->assertSessionHasErrors(['nik' => 'NIK harus 16 digit angka.']);
        }

        $this->assertSame(0, Cavet::count());
    }

    public function test_nik_yang_masih_diproses_atau_ms_ditolak_dengan_status_yang_ada(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        // Pendaftaran aktif di satuan lain tetap menghalangi (BR-09 berlaku nasional).
        $this->buatCavetUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000000101', KodeStatusCavet::DIAJUKAN_KE_TP1);
        $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000000102', KodeStatusCavet::MS);

        $this->actingAs($tp2)
            ->post(route('cavet.store'), $this->isianValid(['nik' => '3578000000000101']))
            ->assertSessionHasErrors('nik');
        $this->assertStringContainsString('Diajukan ke TP-I', session('errors')->first('nik'));

        $this->actingAs($tp2)
            ->post(route('cavet.store'), $this->isianValid(['nik' => '3273000000000102']))
            ->assertSessionHasErrors('nik');
        $this->assertStringContainsString('Memenuhi syarat', session('errors')->first('nik'));

        $this->assertSame(2, Cavet::count());
    }

    public function test_nik_yang_pernah_tms_atau_ditolak_diterima_sebagai_cavet_baru(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $bandung = $this->satuan('TP-II Bandung (contoh)');
        $lamaTms = $this->buatCavetUji($bandung, '3273000000000201', KodeStatusCavet::TMS);
        $lamaDitolak = $this->buatCavetUji($bandung, '3273000000000202', KodeStatusCavet::DITOLAK);

        $this->actingAs($tp2)->post(route('cavet.store'), $this->isianValid(['nik' => '3273000000000201']))
            ->assertSessionHasNoErrors();
        // Q-02 diputuskan Pusvet: berkas DITOLAK diajukan kembali sebagai cavet baru (BR-03).
        $this->actingAs($tp2)->post(route('cavet.store'), $this->isianValid(['nik' => '3273000000000202']))
            ->assertSessionHasNoErrors();

        // Pendaftaran lama tetap tersimpan (NFR-AU2).
        $this->assertSame(2, Cavet::where('nik', '3273000000000201')->count());
        $this->assertSame(KodeStatusCavet::TMS, $lamaTms->fresh()->status->kode);
        $this->assertSame(KodeStatusCavet::DITOLAK, $lamaDitolak->fresh()->status->kode);
    }

    public function test_hanya_tp2_yang_dapat_menambah_cavet(): void
    {
        foreach (['operator.tp1', 'admin.pusat'] as $username) {
            $pengguna = $this->pengguna($username);
            $this->actingAs($pengguna)->get(route('cavet.create'))->assertForbidden();
            $this->actingAs($pengguna)->post(route('cavet.store'), $this->isianValid())->assertForbidden();
        }

        $this->actingAs($this->pengguna('operator.tp2'))->get(route('cavet.create'))
            ->assertOk()
            ->assertSee('Simpan sebagai draft')
            ->assertSee('Anumerta Perdamaian')
            ->assertSee('Terbit saat data disimpan')
            // Keempat pilihan mendapat kotak pencarian di peramban (app.js).
            ->assertSee('<select id="kategori_id" name="kategori_id" data-cari', false)
            ->assertSee('<select id="status_pendaftar" name="status_pendaftar" data-cari', false)
            ->assertSee('<select id="provinsi_id" name="provinsi_id" data-cari', false)
            ->assertSee('<select id="jenis_veteran_id" name="jenis_veteran_id" data-cari', false);
    }

    public function test_daftar_hanya_memuat_cavet_dalam_cakupan_dan_mendukung_pencarian(): void
    {
        $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000000301');
        $this->buatCavetUji($this->satuan('TP-II Bogor (contoh)'), '3201000000000302');
        $this->buatCavetUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000000303');

        $this->actingAs($this->pengguna('operator.tp2'))->get(route('cavet.index'))
            ->assertOk()
            ->assertSee('3273000000000301')
            ->assertDontSee('3201000000000302')
            ->assertDontSee('3578000000000303');

        $this->actingAs($this->pengguna('operator.tp1'))->get(route('cavet.index'))
            ->assertSee('3273000000000301')
            ->assertSee('3201000000000302')
            ->assertDontSee('3578000000000303');

        $this->actingAs($this->pengguna('admin.pusat'))->get(route('cavet.index', ['cari' => '3578']))
            ->assertSee('3578000000000303')
            ->assertDontSee('3273000000000301');

        $this->actingAs($this->pengguna('admin.pusat'))->get(route('cavet.index', ['cari' => 'tidak-ada-yang-cocok']))
            ->assertSee('Tidak ada cavet yang cocok dengan "tidak-ada-yang-cocok"')
            ->assertSee('Atur ulang')
            // Filter aktif tampil sebagai chip yang bisa dihapus.
            ->assertSee('Kata kunci: tidak-ada-yang-cocok');
    }

    public function test_daftar_kosong_dan_pagination_15_baris(): void
    {
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('cavet.index'))
            ->assertSee('Belum ada cavet di satuan ini.');

        $bandung = $this->satuan('TP-II Bandung (contoh)');
        for ($i = 1; $i <= 16; $i++) {
            $this->buatCavetUji($bandung, '32730000000004'.str_pad((string) $i, 2, '0', STR_PAD_LEFT));
        }

        $this->actingAs($this->pengguna('operator.tp2'))->get(route('cavet.index'))
            ->assertSee('Menampilkan 1 sampai 15 dari 16 data')
            ->assertSee('Berikutnya');
    }

    public function test_detail_di_luar_cakupan_ditolak_403(): void
    {
        $surabaya = $this->buatCavetUji($this->satuan('TP-II Surabaya (contoh)'), '3578000000000501');
        $bogor = $this->buatCavetUji($this->satuan('TP-II Bogor (contoh)'), '3201000000000502');

        $this->actingAs($this->pengguna('operator.tp2'))->get(route('cavet.show', $surabaya))->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp2'))->get(route('cavet.show', $bogor))->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp1'))->get(route('cavet.show', $surabaya))->assertForbidden();

        $this->actingAs($this->pengguna('operator.tp1'))->get(route('cavet.show', $bogor))->assertOk();
        $this->actingAs($this->pengguna('admin.pusat'))->get(route('cavet.show', $surabaya))->assertOk();
    }

    public function test_detail_menampilkan_tab_data_dokumen_dan_riwayat(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $this->actingAs($tp2)->post(route('cavet.store'), $this->isianValid());
        $cavet = Cavet::firstOrFail();

        $this->get(route('cavet.show', $cavet))->assertOk()
            ->assertSee('Pejuang Fiktif Satu')
            ->assertSee('1 Januari 1950')
            ->assertSee('IX/BANDUNG/001/XII/2026')
            ->assertSee('Ubah data')
            ->assertSee('Hapus draft');

        $this->get(route('cavet.show', [$cavet, 'tab' => 'dokumen']))->assertOk()
            ->assertSee('Unggah dokumen scan')
            ->assertSee('FV-1')
            ->assertSee('Belum diunggah');

        $this->get(route('cavet.show', [$cavet, 'tab' => 'riwayat']))->assertOk()
            ->assertSee('Dibuat sebagai')
            ->assertSee($tp2->nama);
    }

    public function test_ubah_cavet_draft_dan_aturan_status(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $bandung = $this->satuan('TP-II Bandung (contoh)');
        $draft = $this->buatCavetUji($bandung, '3273000000000601');

        $this->actingAs($tp2)->get(route('cavet.edit', $draft))->assertOk()->assertSee('3273000000000601');
        $this->actingAs($tp2)
            ->put(route('cavet.update', $draft), $this->isianValid(['nik' => '3273000000000601', 'nama' => 'Nama Fiktif Diubah']))
            ->assertRedirect(route('cavet.show', $draft));
        $this->assertSame('Nama Fiktif Diubah', $draft->fresh()->nama);
        // Ubah data tidak mengubah status, jadi tidak ada baris riwayat baru.
        $this->assertSame(0, RiwayatStatusCavet::where('cavet_id', $draft->id)->count());

        // DITOLAK baca saja (BR-11) dan status lain di luar DRAFT tidak bisa diubah.
        $ditolak = $this->buatCavetUji($bandung, '3273000000000602', KodeStatusCavet::DITOLAK);
        $diajukan = $this->buatCavetUji($bandung, '3273000000000603', KodeStatusCavet::DIAJUKAN_KE_TP1);
        foreach ([$ditolak, $diajukan] as $cavet) {
            $this->actingAs($tp2)->get(route('cavet.edit', $cavet))->assertForbidden();
            $this->actingAs($tp2)->put(route('cavet.update', $cavet), $this->isianValid(['nik' => $cavet->nik]))->assertForbidden();
        }
        $this->actingAs($tp2)->get(route('cavet.show', $ditolak))
            ->assertSee('Berkas ini ditolak dan tidak dapat diubah.')
            ->assertDontSee('Ubah data');

        // TP-II satuan lain tidak bisa mengubah.
        $bogor = $this->buatCavetUji($this->satuan('TP-II Bogor (contoh)'), '3201000000000604');
        $this->actingAs($tp2)->put(route('cavet.update', $bogor), $this->isianValid(['nik' => $bogor->nik]))->assertForbidden();
    }

    public function test_ubah_nik_ke_nik_aktif_lain_ditolak(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $bandung = $this->satuan('TP-II Bandung (contoh)');
        $this->buatCavetUji($bandung, '3273000000000701');
        $kedua = $this->buatCavetUji($bandung, '3273000000000702');

        $this->actingAs($tp2)
            ->put(route('cavet.update', $kedua), $this->isianValid(['nik' => '3273000000000701']))
            ->assertSessionHasErrors('nik');

        $this->assertSame('3273000000000702', $kedua->fresh()->nik);
    }

    public function test_hapus_hanya_untuk_draft_dengan_soft_delete(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $bandung = $this->satuan('TP-II Bandung (contoh)');
        $draft = $this->buatCavetUji($bandung, '3273000000000801');
        $diajukan = $this->buatCavetUji($bandung, '3273000000000802', KodeStatusCavet::DIAJUKAN_KE_TP1);

        $this->actingAs($tp2)->delete(route('cavet.destroy', $diajukan))->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp1'))->delete(route('cavet.destroy', $draft))->assertForbidden();

        $this->actingAs($tp2)->delete(route('cavet.destroy', $draft))
            ->assertRedirect(route('cavet.index'))
            ->assertSessionHas('berhasil');

        $this->assertSoftDeleted('cavet', ['id' => $draft->id]);
        $this->assertNotSoftDeleted('cavet', ['id' => $diajukan->id]);
        $this->actingAs($tp2)->get(route('cavet.show', $draft))->assertNotFound();
    }
}
