<?php

namespace App\Services;

use App\Enums\HasilPenetapan;
use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\Golongan;
use App\Models\PenetapanCavet;
use App\Models\Pengguna;
use App\Models\UrutanNpv;
use App\Models\Veteran;
use App\Support\Penggolongan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Pencatatan hasil sidang penetapan (FR-013) serta pembuatan data veteran dan NPV (FR-014).
 * Perubahan status lewat CavetService::ubahStatus agar tetap sesuai matriks dan tercatat di riwayat.
 * Penetapan, veteran, dan nomor urut NPV ditulis di dalam transaksi yang sama.
 */
class PenetapanService
{
    public function __construct(private CavetService $cavetService) {}

    /**
     * Untuk MS, masa bakti boleh dikoreksi Admin Pusat sebagai penentu akhir (Pasal 13 huruf c Permenhan 10/2016).
     * Golongan dihitung ulang dari predikat dan masa bakti (FR-024), lalu disimpan ke cavet dan veteran.
     * Cavet Anumerta langsung menjadi veteran berstatus meninggal (FR-025).
     *
     * @param  array{hasil: string, tanggal_sidang: string, nomor_berita_acara: string, masa_bakti_tahun?: int|null, masa_bakti_bulan?: int|null, alasan_tms?: string|null}  $data
     * @return Veteran|null data veteran baru bila hasilnya MS
     */
    public function tetapkan(Cavet $cavet, Pengguna $pengguna, array $data): ?Veteran
    {
        $hasil = HasilPenetapan::from($data['hasil']);
        $alasan = trim((string) ($data['alasan_tms'] ?? ''));
        $golonganId = null;
        $tahun = isset($data['masa_bakti_tahun']) ? (int) $data['masa_bakti_tahun'] : null;
        $bulan = isset($data['masa_bakti_bulan']) ? (int) $data['masa_bakti_bulan'] : null;

        if ($hasil === HasilPenetapan::MS) {
            $golonganId = $this->golonganPenetapan($cavet, $tahun, $bulan);
        }
        if ($hasil === HasilPenetapan::TMS && $alasan === '') {
            throw ValidationException::withMessages(['alasan_tms' => 'Alasan wajib diisi untuk hasil Tidak memenuhi syarat.']);
        }

        $veteran = null;
        $tujuan = $hasil === HasilPenetapan::MS ? KodeStatusCavet::MS : KodeStatusCavet::TMS;

        // Catatan riwayat sengaja dikosongkan: alasan TMS hanya disimpan di penetapan_cavet
        // agar tidak terbaca TP-II dan TP-I lewat tab Riwayat (BR-06).
        $this->cavetService->ubahStatus($cavet, $pengguna, $tujuan, function (Cavet $terkunci) use ($pengguna, $data, $hasil, $golonganId, $tahun, $bulan, $alasan, &$veteran) {
            PenetapanCavet::create([
                'cavet_id' => $terkunci->id,
                'pengguna_id' => $pengguna->id,
                'hasil' => $hasil,
                'tanggal_sidang' => $data['tanggal_sidang'],
                'nomor_berita_acara' => $data['nomor_berita_acara'],
                'alasan_tms' => $hasil === HasilPenetapan::TMS ? $alasan : null,
            ]);

            if ($hasil === HasilPenetapan::MS) {
                // Masa bakti hasil pemeriksaan Pusat dan golongannya disimpan ke cavet (BR-16).
                $terkunci->update([
                    'masa_bakti_tahun' => $tahun,
                    'masa_bakti_bulan' => $bulan,
                    'golongan_id' => $golonganId,
                ]);
                $terkunci->load('golongan.jenisVeteran');
                $anumerta = $terkunci->anumerta();

                $veteran = Veteran::create([
                    'cavet_id' => $terkunci->id,
                    'golongan_id' => $golonganId,
                    'npv' => $this->terbitkanNpv($terkunci),
                    // Anumerta: pejuang sudah gugur, jadi veteran langsung tercatat meninggal (FR-025, BR-20).
                    'hidup' => ! $anumerta,
                    'tanggal_meninggal' => $anumerta ? $terkunci->tanggal_meninggal : null,
                ]);
            }
        }, asalHarus: KodeStatusCavet::MENUNGGU_PENETAPAN);

        return $veteran;
    }

    /**
     * Golongan untuk hasil MS dari predikat cavet dan masa bakti hasil pemeriksaan Pusat.
     * Predikat tidak dapat diubah pada tahap ini (FR-013).
     */
    private function golonganPenetapan(Cavet $cavet, ?int $tahun, ?int $bulan): int
    {
        $cavet->loadMissing('golongan.jenisVeteran');
        $jenis = $cavet->golongan?->jenisVeteran;

        if ($jenis === null) {
            throw ValidationException::withMessages(['masa_bakti_tahun' => 'Predikat cavet belum tercatat, golongan tidak dapat dihitung.']);
        }

        $total = Penggolongan::totalBulan($tahun, $bulan);
        if ($total === null && Penggolongan::butuhMasaBakti($jenis->kode)) {
            throw ValidationException::withMessages(['masa_bakti_tahun' => 'Masa bakti wajib diisi untuk hasil Memenuhi syarat.']);
        }

        $kode = Penggolongan::kodeGolongan($jenis->kode, $total);
        if ($kode === null) {
            throw ValidationException::withMessages([
                'masa_bakti_tahun' => 'Masa bakti belum mencapai golongan terendah predikat '.$jenis->nama.' (minimal '.Penggolongan::batasTerendah($jenis->kode).').',
            ]);
        }

        return Golongan::where('jenis_veteran_id', $jenis->id)->where('kode', $kode)->value('id');
    }

    /**
     * NPV = awalan dua digit + nomor urut berpanjang tetap (BR-15, D-4).
     * Awalan dari kategori (AD 21, AL 22, AU 23, Polri 24), atau dari provinsi.kode_npv domisili untuk Umum dan PNS.
     * Nomor urut berjalan per awalan (A-04). Baris urutan_npv dikunci (lockForUpdate) sehingga dua penetapan
     * bersamaan dengan awalan sama menunggu giliran dan tidak mendapat nomor yang sama.
     * Harus dipanggil di dalam transaksi. Dipakai juga DemoVeteranSeeder agar NPV demo tidak bentrok dengan NPV baru.
     */
    // TODO validasi: Q-17 (kode wilayah, kode Polri, nomor urut per awalan atau global, panjang nomor)
    public function terbitkanNpv(Cavet $cavet): string
    {
        $cavet->loadMissing('kategori', 'provinsi');
        $awalan = $cavet->kategori->awalan_npv ?? $cavet->provinsi->kode_npv;
        $panjang = config('sisdavet.npv_panjang_nomor_urut');

        // Baris awalan dibuat bila belum ada. ON CONFLICT DO NOTHING aman bila dua transaksi membuatnya bersamaan.
        UrutanNpv::insertOrIgnore([
            'awalan' => $awalan,
            'nomor_terakhir' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $urutan = UrutanNpv::where('awalan', $awalan)->lockForUpdate()->firstOrFail();
        $nomor = $urutan->nomor_terakhir + 1;

        if (strlen((string) $nomor) > $panjang) {
            throw new RuntimeException("Nomor urut NPV untuk awalan {$awalan} sudah habis.");
        }

        $urutan->update(['nomor_terakhir' => $nomor]);

        return $awalan.str_pad((string) $nomor, $panjang, '0', STR_PAD_LEFT);
    }
}
