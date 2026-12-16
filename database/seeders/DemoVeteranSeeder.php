<?php

namespace Database\Seeders;

use App\Enums\HasilPenetapan;
use App\Enums\JenisKelamin;
use App\Enums\KodeStatusCavet;
use App\Models\AhliWaris;
use App\Models\AhliWarisCavet;
use App\Models\Cavet;
use App\Models\Golongan;
use App\Models\HubunganKeluarga;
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
use App\Support\NomorPendaftaran;
use App\Support\Penggolongan;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Data veteran demo FIKTIF untuk dashboard (Sprint 5): lintas provinsi domisili, hidup dan meninggal, enam kelompok jenis.
 * Versi 1.3: nomor pendaftaran dari penghitung satuan, masa bakti sesuai golongan, sebagian veteran masih menunggu KEP,
 * dan beberapa Cavet Anumerta yang langsung tercatat meninggal.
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

    /** Pola jenis veteran berulang, supaya keenam kelompok muncul dengan jumlah berbeda. */
    private const POLA_JENIS = ['PKRI', 'PKRI', 'TRIKORA', 'DWIKORA', 'SEROJA', 'PKRI', 'PERDAMAIAN', 'TRIKORA', 'ANUMERTA_DWIKORA', 'PKRI', 'ANUMERTA_PKRI'];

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
        $hubunganIstri = HubunganKeluarga::where('nama', '!=', HubunganKeluarga::NAMA_ORANG_TUA)->orderBy('id')->value('id');

        // Aman dijalankan ulang: NIK demo yang sudah ada dilewati.
        $nikAda = array_flip(Cavet::withTrashed()->where('nik', 'like', '9900000000%')->pluck('nik')->all());

        // Satu transaksi untuk seluruh data demo agar jumlah perjalanan ke basis data (Neon) sedikit.
        DB::transaction(function () use ($penetapan, $admin, $statusMs, $statusMenunggu, $kategoriUmum, $kategoriAd, $golongan, $jenisAda, $nikAda, $hubunganIstri) {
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
                        $golonganTerpilih = $pilihanGolongan[$nomor % $pilihanGolongan->count()];
                        $golonganId = $golonganTerpilih->id;
                        $anumerta = str_starts_with($kodeJenis, JenisVeteran::AWALAN_ANUMERTA);
                        // Masa bakti tepat di ambang golongan terpilih. Predikat tanpa ambang (Perdamaian) diberi 2 tahun,
                        // Anumerta tanpa masa bakti.
                        $masaBakti = match (true) {
                            ! Penggolongan::butuhMasaBakti($kodeJenis) => null,
                            Penggolongan::selaluA($kodeJenis) => 24,
                            default => Penggolongan::ambang()[$kodeJenis][$golonganTerpilih->kode],
                        };

                        $kategori = $nomor % 10 === 5 ? $kategoriAd : $kategoriUmum;
                        $tahunSidang = 2024 + $nomor % 3;
                        $tanggalDaftar = Carbon::create($tahunSidang, 1 + $nomor % 9, 10);

                        // Nomor urut berjalan per tempat pendaftaran (FR-023).
                        $satuan->increment('nomor_urut_pendaftaran');

                        $cavet = Cavet::create([
                            'satuan_id' => $satuan->id,
                            // Sebagian kecil kategori AD agar NPV berawalan kategori ikut terlihat.
                            'kategori_id' => $kategori->id,
                            'provinsi_id' => $provinsi->id,
                            'golongan_id' => $golonganId,
                            'status_cavet_id' => $statusMs,
                            'nomor_urut_pendaftaran' => $satuan->nomor_urut_pendaftaran,
                            'nomor_pendaftaran' => NomorPendaftaran::susun($kategori->awalan_npv ?? $provinsi->kode_npv, $satuan->kode_pendaftaran, $satuan->nomor_urut_pendaftaran, $tanggalDaftar),
                            'tanggal_pendaftaran' => $tanggalDaftar->toDateString(),
                            'masa_bakti_tahun' => $masaBakti === null ? null : intdiv($masaBakti, 12),
                            'masa_bakti_bulan' => $masaBakti === null ? null : $masaBakti % 12,
                            'tanggal_meninggal' => $anumerta ? '1995-08-17' : null,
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

                        // Tahun sidang dibuat bervariasi (2024 sampai 2026); KEP terbit sebulan sesudahnya.
                        PenetapanCavet::create([
                            'cavet_id' => $cavet->id,
                            'pengguna_id' => $admin->id,
                            'hasil' => HasilPenetapan::MS,
                            'tanggal_sidang' => "{$tahunSidang}-11-20",
                            'nomor_berita_acara' => "BA-CONTOH/{$nomor}/{$tahunSidang}",
                        ]);

                        // Relasi dipasang langsung agar terbitkanNpv tidak memuatnya ulang.
                        $cavet->setRelation('kategori', $kategori)->setRelation('provinsi', $provinsi);

                        // Sebagian penetapan 2026 belum punya KEP, agar kartu "Menunggu KEP" terisi.
                        $punyaKep = ! ($tahunSidang === 2026 && $nomor % 2 === 0);
                        $veteran = Veteran::create([
                            'cavet_id' => $cavet->id,
                            'golongan_id' => $golonganId,
                            'npv' => $penetapan->terbitkanNpv($cavet),
                            'hidup' => ! $anumerta && $nomor % 4 !== 3,
                            'tanggal_meninggal' => $anumerta ? '1995-08-17' : null,
                            'nomor_kep' => $punyaKep ? "KEP/CONTOH/{$tahunSidang}" : null,
                            'tanggal_kep' => $punyaKep ? "{$tahunSidang}-12-20" : null,
                            'nomor_urut_kep' => $punyaKep ? $nomor : null,
                        ]);

                        if ($anumerta) {
                            $ahliWaris = AhliWaris::firstOrCreate(
                                ['nik' => '9800000000'.str_pad((string) $nomor, 6, '0', STR_PAD_LEFT)],
                                ['nama' => 'Ahli Waris Contoh '.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT), 'tanggal_lahir' => '1960-01-01', 'alamat' => 'Alamat fiktif ahli waris'],
                            );
                            AhliWarisCavet::create([
                                'cavet_id' => $cavet->id,
                                'ahli_waris_id' => $ahliWaris->id,
                                'hubungan_keluarga_id' => $hubunganIstri,
                            ]);
                        }
                    }
                }
            }
        });
    }
}
