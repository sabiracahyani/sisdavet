<?php

namespace Database\Seeders;

use App\Enums\HasilPenetapan;
use App\Enums\JenisKelamin;
use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\Golongan;
use App\Models\JenisVeteran;
use App\Models\Kategori;
use App\Models\PenetapanCavet;
use App\Models\Pengguna;
use App\Models\Provinsi;
use App\Models\RiwayatStatusCavet;
use App\Models\Satuan;
use App\Models\StatusCavet;
use App\Models\Veteran;
use App\Services\PenetapanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Data veteran demo FIKTIF untuk dashboard (Sprint 5): lintas provinsi domisili, hidup dan meninggal, lima jenis.
 * NIK diawali 99 (bukan kode provinsi mana pun) dan nama berpola "Veteran Contoh NN" agar jelas fiktif.
 * Domisili sengaja tidak selalu sama dengan provinsi satuan pendaftar, untuk memperlihatkan keputusan D-6.
 * Riwayat hanya memuat langkah terakhir (penetapan MS) dengan catatan bahwa barisnya data demo.
 * Tidak dijalankan di produksi dan di pengujian otomatis (pengujian memanggilnya sendiri bila perlu).
 */
class DemoVeteranSeeder extends Seeder
{
    /** Satuan pendaftar => provinsi domisili => jumlah veteran. */
    private const SEBARAN = [
        'TP-II Bandung (contoh)' => ['JAWA BARAT' => 9, 'DKI JAKARTA' => 2, 'BANTEN' => 1],
        'TP-II Bogor (contoh)' => ['JAWA BARAT' => 6, 'DKI JAKARTA' => 3, 'JAWA TENGAH' => 1],
        'TP-II Surabaya (contoh)' => ['JAWA TIMUR' => 8, 'BALI' => 2, 'NTB' => 1],
        'TP-II Malang (contoh)' => ['JAWA TIMUR' => 5, 'D.I. YOGYAKARTA' => 2, 'SULAWESI SELATAN' => 1],
    ];

    /** Pola jenis veteran berulang, supaya kelima jenis muncul dengan jumlah berbeda. */
    private const POLA_JENIS = ['PKRI', 'PKRI', 'TRIKORA', 'DWIKORA', 'SEROJA', 'PKRI', 'PERDAMAIAN', 'TRIKORA'];

    public function run(PenetapanService $penetapan): void
    {
        if (App::environment('production')) {
            throw new RuntimeException('DemoVeteranSeeder tidak boleh dijalankan di produksi.');
        }

        $admin = Pengguna::where('username', 'admin.pusat')->firstOrFail();
        $statusMs = StatusCavet::idDari(KodeStatusCavet::MS);
        $statusMenunggu = StatusCavet::idDari(KodeStatusCavet::MENUNGGU_PENETAPAN);
        $kategoriUmum = Kategori::where('kode', 'UMUM')->firstOrFail();
        $kategoriAd = Kategori::where('kode', 'AD')->firstOrFail();
        $golongan = Golongan::with('jenisVeteran:id,kode')->get()->groupBy('jenisVeteran.kode');
        $jenisAda = JenisVeteran::pluck('kode')->all();

        // Aman dijalankan ulang: NIK demo yang sudah ada dilewati.
        $nikAda = array_flip(Cavet::withTrashed()->where('nik', 'like', '9900000000%')->pluck('nik')->all());

        // Satu transaksi untuk seluruh data demo agar jumlah perjalanan ke basis data (Neon) sedikit.
        DB::transaction(function () use ($penetapan, $admin, $statusMs, $statusMenunggu, $kategoriUmum, $kategoriAd, $golongan, $jenisAda, $nikAda) {
            $nomor = 0;

            foreach (self::SEBARAN as $namaSatuan => $perProvinsi) {
                $satuan = Satuan::where('nama', $namaSatuan)->firstOrFail();

                foreach ($perProvinsi as $namaProvinsi => $jumlah) {
                    $provinsi = Provinsi::where('nama', $namaProvinsi)->firstOrFail();

                    for ($i = 0; $i < $jumlah; $i++) {
                        $nomor++;
                        $nik = '9900000000'.str_pad((string) $nomor, 6, '0', STR_PAD_LEFT);

                        if (isset($nikAda[$nik])) {
                            continue;
                        }

                        $kodeJenis = self::POLA_JENIS[$nomor % count(self::POLA_JENIS)];
                        if (! in_array($kodeJenis, $jenisAda, true)) {
                            throw new RuntimeException("Jenis veteran {$kodeJenis} belum di-seed.");
                        }
                        $pilihanGolongan = $golongan[$kodeJenis];
                        $golonganId = $pilihanGolongan[$nomor % $pilihanGolongan->count()]->id;

                        $kategori = $nomor % 10 === 5 ? $kategoriAd : $kategoriUmum;

                        $cavet = Cavet::create([
                            'satuan_id' => $satuan->id,
                            // Sebagian kecil kategori AD agar NPV berawalan kategori ikut terlihat.
                            'kategori_id' => $kategori->id,
                            'provinsi_id' => $provinsi->id,
                            'usul_golongan_id' => $golonganId,
                            'status_cavet_id' => $statusMs,
                            'nik' => $nik,
                            'nama' => 'Veteran Contoh '.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT),
                            'tempat_lahir' => 'Kota Contoh',
                            'tanggal_lahir' => sprintf('19%02d-%02d-01', 40 + $nomor % 20, 1 + $nomor % 12),
                            'jenis_kelamin' => $nomor % 6 === 0 ? JenisKelamin::P : JenisKelamin::L,
                            'alamat' => "Alamat fiktif nomor {$nomor}",
                            'riwayat_perjuangan' => 'Riwayat perjuangan fiktif untuk data demo.',
                        ]);

                        RiwayatStatusCavet::create([
                            'cavet_id' => $cavet->id,
                            'status_asal_id' => $statusMenunggu,
                            'status_tujuan_id' => $statusMs,
                            'pengguna_id' => $admin->id,
                            'catatan' => 'Data demo fiktif dari seeder.',
                        ]);

                        // Tahun sidang dibuat bervariasi (2024 sampai 2026) agar filter tahun di dashboard terlihat.
                        $tahunSidang = 2024 + $nomor % 3;
                        PenetapanCavet::create([
                            'cavet_id' => $cavet->id,
                            'pengguna_id' => $admin->id,
                            'hasil' => HasilPenetapan::MS,
                            'tanggal_sidang' => "{$tahunSidang}-11-20",
                            'nomor_berita_acara' => "BA-CONTOH/{$nomor}/{$tahunSidang}",
                        ]);

                        // Relasi dipasang langsung agar terbitkanNpv tidak memuatnya ulang.
                        $cavet->setRelation('kategori', $kategori)->setRelation('provinsi', $provinsi);

                        // Tanggal meninggal dibiarkan kosong sampai D-5 diputuskan.
                        Veteran::create([
                            'cavet_id' => $cavet->id,
                            'golongan_id' => $golonganId,
                            'npv' => $penetapan->terbitkanNpv($cavet),
                            'hidup' => $nomor % 4 !== 3,
                        ]);
                    }
                }
            }
        });
    }
}
