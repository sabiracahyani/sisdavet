<?php

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Provinsi;
use App\Models\Satuan;
use App\Models\StatusCavet;
use App\Models\Veteran;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Sprint 0: skema 24 tabel, seeder master, seeder demo, indeks unik parsial NIK.
class SkemaDanSeederTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const TABEL_ERD = [
        'peran', 'provinsi', 'satuan', 'kategori', 'jenis_veteran', 'golongan', 'jenis_dokumen',
        'hubungan_keluarga', 'status_cavet', 'status_pengajuan',
        'pengguna', 'cavet', 'dokumen_cavet', 'riwayat_status_cavet', 'verifikasi_cavet',
        'penetapan_cavet', 'veteran', 'urutan_npv', 'pengajuan_ahli_waris', 'ahli_waris',
        'detail_pengajuan_ahli_waris', 'dokumen_pengajuan', 'riwayat_status_pengajuan', 'verifikasi_pengajuan',
        'ahli_waris_cavet',
    ];

    public function test_basis_data_berisi_tepat_25_tabel_sesuai_erd(): void
    {
        // Tabel "migrations" milik Laravel tidak dihitung.
        $tabel = collect(DB::select(
            "SELECT table_name FROM information_schema.tables
             WHERE table_schema = 'public' AND table_type = 'BASE TABLE' AND table_name <> 'migrations'"
        ))->pluck('table_name')->sort()->values()->all();

        $harapan = collect(self::TABEL_ERD)->sort()->values()->all();

        $this->assertCount(25, $tabel);
        $this->assertSame($harapan, $tabel);
    }

    public function test_seeder_master_mengisi_jumlah_baris_sesuai_appendix_d(): void
    {
        $this->assertSame(3, DB::table('peran')->count());
        $this->assertSame(38, DB::table('provinsi')->count());
        // Versi 1.3: kategori PNS, sepuluh predikat (BR-27), golongan A sampai E hanya untuk empat predikat berambang.
        $this->assertSame(6, DB::table('kategori')->count());
        $this->assertSame(10, DB::table('jenis_veteran')->count());
        $this->assertSame(26, DB::table('golongan')->count());
        $this->assertSame(28, DB::table('jenis_dokumen')->count());
        $this->assertSame(3, DB::table('hubungan_keluarga')->count());
        // Tanpa DIKEMBALIKAN sejak PRD 1.2.
        $this->assertSame(7, DB::table('status_cavet')->count());
        $this->assertSame(5, DB::table('status_pengajuan')->count());
    }

    public function test_kode_npv_provinsi_disimpan_sebagai_teks_tanpa_kehilangan_nol(): void
    {
        $this->assertSame('01', Provinsi::where('nama', 'ACEH')->value('kode_npv'));
        $this->assertSame(0, Provinsi::where('nama', 'SEMUA PROVINSI')->count());
        // Kode tidak unik. Sumatera Selatan, Bengkulu, dan Bangka Belitung memakai 06.
        $this->assertSame(3, Provinsi::where('kode_npv', '06')->count());
    }

    public function test_kategori_memakai_awalan_npv_dari_prd(): void
    {
        $this->assertSame('21', Kategori::where('kode', 'AD')->value('awalan_npv'));
        $this->assertSame('24', Kategori::where('kode', 'POLRI')->value('awalan_npv'));
        $this->assertNull(Kategori::where('kode', 'UMUM')->value('awalan_npv'));
    }

    public function test_seeder_demo_membuat_hierarki_satuan_dan_tiga_akun(): void
    {
        $this->assertSame(1, Satuan::where('tingkat', 'PUSAT')->count());
        $this->assertSame(2, Satuan::where('tingkat', 'TP1')->count());
        $this->assertSame(4, Satuan::where('tingkat', 'TP2')->count());
        $this->assertSame(3, Pengguna::count());

        $operator = Pengguna::where('username', 'operator.tp2')->firstOrFail();
        $this->assertSame('TP2', $operator->satuan->tingkat->value);
        $this->assertSame('TP1', $operator->satuan->induk->tingkat->value);

        // Kata sandi tersimpan dalam bentuk hash, bukan teks asli.
        $this->assertNotSame(DemoSeeder::KATA_SANDI_DEMO, $operator->password);
        $this->assertTrue(Hash::check(DemoSeeder::KATA_SANDI_DEMO, $operator->password));
    }

    public function test_indeks_parsial_menolak_nik_ganda_yang_masih_aktif(): void
    {
        $this->buatCavet('3201010101010001', KodeStatusCavet::DRAFT);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->buatCavet('3201010101010001', KodeStatusCavet::DRAFT);
    }

    public function test_indeks_parsial_mengizinkan_nik_yang_pernah_tms_atau_ditolak(): void
    {
        $this->buatCavet('3201010101010002', KodeStatusCavet::TMS);
        $this->buatCavet('3201010101010002', KodeStatusCavet::DITOLAK);
        $this->buatCavet('3201010101010002', KodeStatusCavet::DRAFT);

        $this->assertSame(3, Cavet::where('nik', '3201010101010002')->count());
    }

    public function test_npv_ditampilkan_dengan_format_titik(): void
    {
        $veteran = new Veteran(['npv' => '21211341']);

        $this->assertSame('21.211.341', $veteran->npv_tampil);
        $this->assertSame(6, config('sisdavet.npv_panjang_nomor_urut'));
    }

    /** Membuat baris cavet langsung untuk menguji indeks. Bukan logika proses. */
    private function buatCavet(string $nik, KodeStatusCavet $status): Cavet
    {
        return Cavet::create([
            'satuan_id' => Satuan::where('tingkat', 'TP2')->value('id'),
            'kategori_id' => Kategori::where('kode', 'UMUM')->value('id'),
            'provinsi_id' => Provinsi::where('nama', 'JAWA BARAT')->value('id'),
            'status_cavet_id' => StatusCavet::where('kode', $status->value)->value('id'),
            'nik' => $nik,
            'nama' => 'Cavet Fiktif',
            'tempat_lahir' => 'Kota Contoh',
            'tanggal_lahir' => '1950-01-01',
            'jenis_kelamin' => JenisKelamin::L,
            'alamat' => 'Alamat fiktif',
        ]);
    }
}
