<?php

namespace Tests\Feature;

use App\Enums\KodeStatusCavet;
use App\Models\DokumenCavet;
use App\Models\JenisDokumen;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\Concerns\MembuatDataUji;
use Tests\TestCase;

// FR-007, NFR-S3, NFR-S5.
class DokumenCavetTest extends TestCase
{
    use MembuatDataUji;
    use RefreshDatabase;

    protected $seed = true;

    private string $disk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->disk = config('sisdavet.disk_dokumen');
        Storage::fake($this->disk);
    }

    private function jenis(string $nama): int
    {
        return JenisDokumen::where('nama', $nama)->value('id');
    }

    public function test_tp2_mengunggah_dokumen_ke_disk_privat(): void
    {
        $cavet = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000001001');

        $this->actingAs($this->pengguna('operator.tp2'))
            ->post(route('cavet.dokumen.store', $cavet), [
                'jenis_dokumen_id' => $this->jenis('FV-1'),
                'berkas' => UploadedFile::fake()->create('fv1-fiktif.pdf', 300, 'application/pdf'),
            ])
            ->assertRedirect(route('cavet.show', [$cavet, 'tab' => 'dokumen']))
            ->assertSessionHas('berhasil', 'Dokumen FV-1 tersimpan.');

        $dokumen = DokumenCavet::where('cavet_id', $cavet->id)->firstOrFail();
        $this->assertSame('fv1-fiktif.pdf', $dokumen->nama_file);
        $this->assertSame('application/pdf', $dokumen->mime_type);
        $this->assertStringStartsWith("cavet/{$cavet->id}/", $dokumen->path);
        Storage::disk($this->disk)->assertExists($dokumen->path);
    }

    public function test_penyimpanan_gagal_ditolak_dan_tidak_membuat_baris_dokumen(): void
    {
        $cavet = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000001009');

        // Disk menolak menulis (misalnya kunci penyimpanan objek salah): putFileAs mengembalikan false.
        $diskGagal = Mockery::mock(Filesystem::class);
        $diskGagal->shouldReceive('putFileAs')->andReturn(false);
        Storage::shouldReceive('disk')->with($this->disk)->andReturn($diskGagal);

        $this->actingAs($this->pengguna('operator.tp2'))
            ->post(route('cavet.dokumen.store', $cavet), [
                'jenis_dokumen_id' => $this->jenis('FV-1'),
                'berkas' => UploadedFile::fake()->create('fv1-fiktif.pdf', 300, 'application/pdf'),
            ])
            ->assertSessionHasErrors('berkas')
            ->assertSessionMissing('berhasil');

        $this->assertSame(0, DokumenCavet::where('cavet_id', $cavet->id)->count());
    }

    public function test_unggah_ulang_jenis_sama_menggantikan_berkas_lama(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $cavet = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000001002');
        $isian = fn (string $nama) => [
            'jenis_dokumen_id' => $this->jenis('Fotokopi KTP'),
            'berkas' => UploadedFile::fake()->image($nama),
        ];

        $this->actingAs($tp2)->post(route('cavet.dokumen.store', $cavet), $isian('ktp-lama.jpg'));
        $pathLama = DokumenCavet::where('cavet_id', $cavet->id)->value('path');

        $this->actingAs($tp2)->post(route('cavet.dokumen.store', $cavet), $isian('ktp-baru.png'));

        $this->assertSame(1, DokumenCavet::where('cavet_id', $cavet->id)->count());
        $baru = DokumenCavet::where('cavet_id', $cavet->id)->firstOrFail();
        $this->assertSame('ktp-baru.png', $baru->nama_file);
        Storage::disk($this->disk)->assertMissing($pathLama);
        Storage::disk($this->disk)->assertExists($baru->path);
    }

    public function test_tipe_ukuran_dan_jenis_berkas_divalidasi(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $cavet = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000001003');
        $url = route('cavet.dokumen.store', $cavet);

        $this->actingAs($tp2)->post($url, [
            'jenis_dokumen_id' => $this->jenis('FV-1'),
            'berkas' => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors(['berkas' => 'Berkas harus berupa PDF, JPG, atau PNG.']);

        $this->actingAs($tp2)->post($url, [
            'jenis_dokumen_id' => $this->jenis('FV-1'),
            'berkas' => UploadedFile::fake()->create('besar.pdf', config('sisdavet.dokumen_maks_kb') + 1, 'application/pdf'),
        ])->assertSessionHasErrors(['berkas' => 'Ukuran berkas paling besar 4 MB.']);

        // FV-7 diunggah TP-I, dan dokumen ahli waris bukan untuk cavet.
        foreach (['FV-7', 'Surat kematian'] as $nama) {
            $this->actingAs($tp2)->post($url, [
                'jenis_dokumen_id' => $this->jenis($nama),
                'berkas' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            ])->assertSessionHasErrors(['jenis_dokumen_id' => 'Jenis dokumen yang dipilih tidak tersedia.']);
        }

        $this->assertSame(0, DokumenCavet::count());
    }

    public function test_unggah_hanya_untuk_draft_milik_satuan_sendiri(): void
    {
        $tp2 = $this->pengguna('operator.tp2');
        $isian = fn () => [
            'jenis_dokumen_id' => $this->jenis('FV-1'),
            'berkas' => UploadedFile::fake()->create('fv1.pdf', 10, 'application/pdf'),
        ];

        $ditolak = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000001004', KodeStatusCavet::DITOLAK);
        $this->actingAs($tp2)->post(route('cavet.dokumen.store', $ditolak), $isian())->assertForbidden();

        $diajukan = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000001005', KodeStatusCavet::DIAJUKAN_KE_TP1);
        $this->actingAs($tp2)->post(route('cavet.dokumen.store', $diajukan), $isian())->assertForbidden();

        $draft = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000001007');
        $this->actingAs($tp2)->post(route('cavet.dokumen.store', $draft), $isian())->assertSessionHasNoErrors();

        $bogor = $this->buatCavetUji($this->satuan('TP-II Bogor (contoh)'), '3201000000001006');
        $this->actingAs($tp2)->post(route('cavet.dokumen.store', $bogor), $isian())->assertForbidden();
        $this->actingAs($this->pengguna('operator.tp1'))->post(route('cavet.dokumen.store', $bogor), $isian())->assertForbidden();

        $this->assertSame(1, DokumenCavet::count());
    }

    public function test_unduh_hanya_untuk_pengguna_dalam_cakupan(): void
    {
        $cavet = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000001007');
        $this->actingAs($this->pengguna('operator.tp2'))->post(route('cavet.dokumen.store', $cavet), [
            'jenis_dokumen_id' => $this->jenis('FV-2'),
            'berkas' => UploadedFile::fake()->create('fv2-fiktif.pdf', 20, 'application/pdf'),
        ]);
        $dokumen = DokumenCavet::firstOrFail();
        $url = route('cavet.dokumen.unduh', [$cavet, $dokumen]);

        $this->actingAs($this->pengguna('operator.tp2'))->get($url)->assertOk()->assertDownload('fv2-fiktif.pdf');
        $this->actingAs($this->pengguna('operator.tp1'))->get($url)->assertOk();
        $this->actingAs($this->pengguna('admin.pusat'))->get($url)->assertOk();

        // Operator TP-II satuan lain (Surabaya) tidak boleh mengunduh.
        $tp2Lain = $this->pengguna('operator.tp2')->replicate();
        $tp2Lain->username = 'operator.surabaya.uji';
        $tp2Lain->satuan_id = $this->satuan('TP-II Surabaya (contoh)')->id;
        $tp2Lain->save();
        $this->actingAs($tp2Lain->fresh())->get($url)->assertForbidden();

        // Id dokumen tidak bisa dipasangkan dengan cavet lain.
        $cavetLain = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000001008');
        $this->actingAs($this->pengguna('operator.tp2'))
            ->get(route('cavet.dokumen.unduh', [$cavetLain, $dokumen]))
            ->assertNotFound();

        // Tanpa masuk, dialihkan ke halaman masuk.
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_berkas_tidak_dapat_dibuka_lewat_url_publik(): void
    {
        $cavet = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000001009');
        $this->actingAs($this->pengguna('operator.tp2'))->post(route('cavet.dokumen.store', $cavet), [
            'jenis_dokumen_id' => $this->jenis('FV-1'),
            'berkas' => UploadedFile::fake()->create('fv1.pdf', 10, 'application/pdf'),
        ]);
        $path = DokumenCavet::value('path');

        $this->get('/storage/'.$path)->assertNotFound();
        $this->get('/'.$path)->assertNotFound();
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    public function test_kiriman_melebihi_batas_php_mendapat_halaman_berkas_terlalu_besar(): void
    {
        $cavet = $this->buatCavetUji($this->satuan('TP-II Bandung (contoh)'), '3273000000007901');
        $asal = route('cavet.show', [$cavet, 'tab' => 'dokumen']);

        // Content-Length di atas post_max_size memicu PostTooLargeException, seperti berkas puluhan MB.
        // Sebelumnya halaman debug memuat seluruh kiriman dan PHP kehabisan memori (galat 500).
        $this->actingAs($this->pengguna('operator.tp2'))
            ->call('POST', route('cavet.dokumen.store', $cavet), server: ['CONTENT_LENGTH' => 100 * 1024 * 1024, 'HTTP_REFERER' => $asal])
            ->assertStatus(413)
            ->assertSee('Berkas terlalu besar')
            ->assertSee('Ukuran berkas paling besar 4 MB.')
            ->assertSee('href="'.e($asal).'"', false);

        // Tautan kembali hanya ke situs ini sendiri.
        $this->actingAs($this->pengguna('operator.tp2'))
            ->call('POST', route('cavet.dokumen.store', $cavet), server: ['CONTENT_LENGTH' => 100 * 1024 * 1024, 'HTTP_REFERER' => 'https://contoh.invalid/jebakan'])
            ->assertStatus(413)
            ->assertDontSee('contoh.invalid')
            ->assertDontSee('Kembali ke halaman sebelumnya');

        $this->assertSame(0, DokumenCavet::where('cavet_id', $cavet->id)->count());
    }
}
