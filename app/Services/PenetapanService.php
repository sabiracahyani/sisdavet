<?php

namespace App\Services;

use App\Enums\HasilPenetapan;
use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\PenetapanCavet;
use App\Models\Pengguna;
use App\Models\UrutanNpv;
use App\Models\Veteran;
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
     * @param  array{hasil: string, tanggal_sidang: string, nomor_berita_acara: string, golongan_id?: int|null, alasan_tms?: string|null}  $data
     * @return Veteran|null data veteran baru bila hasilnya MS
     */
    public function tetapkan(Cavet $cavet, Pengguna $pengguna, array $data): ?Veteran
    {
        $hasil = HasilPenetapan::from($data['hasil']);
        $golonganId = $data['golongan_id'] ?? null;
        $alasan = trim((string) ($data['alasan_tms'] ?? ''));

        if ($hasil === HasilPenetapan::MS && ! $golonganId) {
            throw ValidationException::withMessages(['golongan_id' => 'Pilih golongan untuk hasil Memenuhi syarat.']);
        }
        if ($hasil === HasilPenetapan::TMS && $alasan === '') {
            throw ValidationException::withMessages(['alasan_tms' => 'Alasan wajib diisi untuk hasil Tidak memenuhi syarat.']);
        }

        $veteran = null;
        $tujuan = $hasil === HasilPenetapan::MS ? KodeStatusCavet::MS : KodeStatusCavet::TMS;

        // Catatan riwayat sengaja dikosongkan: alasan TMS hanya disimpan di penetapan_cavet
        // agar tidak terbaca TP-II dan TP-I lewat tab Riwayat (BR-06).
        $this->cavetService->ubahStatus($cavet, $pengguna, $tujuan, function (Cavet $terkunci) use ($pengguna, $data, $hasil, $golonganId, $alasan, &$veteran) {
            PenetapanCavet::create([
                'cavet_id' => $terkunci->id,
                'pengguna_id' => $pengguna->id,
                'hasil' => $hasil,
                'tanggal_sidang' => $data['tanggal_sidang'],
                'nomor_berita_acara' => $data['nomor_berita_acara'],
                'alasan_tms' => $hasil === HasilPenetapan::TMS ? $alasan : null,
            ]);

            if ($hasil === HasilPenetapan::MS) {
                // Golongan ditetapkan Admin Pusat dan boleh berbeda dari usulan TP-II (BR-16).
                $veteran = Veteran::create([
                    'cavet_id' => $terkunci->id,
                    'golongan_id' => $golonganId,
                    'npv' => $this->terbitkanNpv($terkunci),
                    'hidup' => true,
                ]);
            }
        }, asalHarus: KodeStatusCavet::MENUNGGU_PENETAPAN);

        return $veteran;
    }

    /**
     * NPV = awalan dua digit + nomor urut berpanjang tetap (BR-15, D-4).
     * Awalan dari kategori (AD 21, AL 22, AU 23, Polri 24), atau dari provinsi.kode_npv domisili untuk Umum.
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
