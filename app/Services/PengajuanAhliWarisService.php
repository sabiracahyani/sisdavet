<?php

namespace App\Services;

use App\Enums\KodePeran;
use App\Enums\KodeStatusPengajuan;
use App\Enums\PeruntukanDokumen;
use App\Enums\TingkatVerifikasi;
use App\Models\AhliWaris;
use App\Models\Cavet;
use App\Models\DetailPengajuanAhliWaris;
use App\Models\DokumenPengajuan;
use App\Models\JenisDokumen;
use App\Models\PengajuanAhliWaris;
use App\Models\Pengguna;
use App\Models\RiwayatStatusPengajuan;
use App\Models\StatusPengajuan;
use App\Models\VerifikasiPengajuan;
use App\Models\Veteran;
use App\Support\HariKerja;
use App\Support\MatriksStatusPengajuan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Proses pengajuan ahli waris (FR-018 sampai FR-022, BR-21, BR-22).
 * Pola sama dengan CavetService: setiap perubahan status lewat ubahStatus() agar sesuai matriks
 * dan tercatat di riwayat dalam satu transaksi.
 */
class PengajuanAhliWarisService
{
    /**
     * Buat pengajuan DRAFT dengan satu ahli waris pertama (FR-018).
     * Baris veteran dikunci agar dua pengajuan untuk veteran yang sama tidak lolos bersamaan (BR-21).
     *
     * @param  array{tanggal_meninggal?: string|null, nik: string, nama: string, tanggal_lahir: string, alamat: string, hubungan_keluarga_id: int}  $data
     */
    public function buat(Pengguna $pengguna, Veteran $veteran, array $data): PengajuanAhliWaris
    {
        return DB::transaction(function () use ($pengguna, $veteran, $data) {
            $terkunci = Veteran::whereKey($veteran->id)->lockForUpdate()->firstOrFail();
            $this->pastikanTidakAdaPengajuanAktif($terkunci);

            $draft = StatusPengajuan::idDari(KodeStatusPengajuan::DRAFT);

            $pengajuan = PengajuanAhliWaris::create([
                'veteran_id' => $terkunci->id,
                'status_pengajuan_id' => $draft,
                'tanggal_meninggal' => $data['tanggal_meninggal'] ?? null,
            ]);

            RiwayatStatusPengajuan::create([
                'pengajuan_ahli_waris_id' => $pengajuan->id,
                'status_asal_id' => null,
                'status_tujuan_id' => $draft,
                'pengguna_id' => $pengguna->id,
            ]);

            $this->tambahAhliWaris($pengajuan, $data);

            return $pengajuan;
        });
    }

    /**
     * BR-21: satu veteran tidak boleh memiliki dua pengajuan aktif.
     * Pengajuan yang sudah DISETUJUI juga menghalangi pengajuan baru, karena ahli warisnya sudah tercatat.
     */
    // TODO validasi: Q-19 (apakah pengajuan baru boleh dibuat setelah ada yang DISETUJUI)
    public function pastikanTidakAdaPengajuanAktif(Veteran $veteran): void
    {
        $ada = $this->pengajuanPenghalang([$veteran->id])->get($veteran->id);

        if ($ada) {
            throw ValidationException::withMessages([
                'veteran_id' => "Veteran ini sudah memiliki pengajuan ahli waris berstatus {$ada->status->kode->label()}. "
                    .'Pengajuan baru hanya bisa dibuat bila pengajuan sebelumnya ditolak.',
            ]);
        }
    }

    /**
     * Pengajuan yang menghalangi pengajuan baru (aktif atau DISETUJUI), satu per veteran, dalam satu query.
     * Dipakai aturan BR-21 di atas dan hasil pencarian veteran, agar tombol Pilih tidak tampil
     * untuk veteran yang pasti ditolak (temuan uji T-03).
     *
     * @param  iterable<int>  $veteranIds
     * @return Collection<int, PengajuanAhliWaris> berkunci veteran_id
     */
    public function pengajuanPenghalang(iterable $veteranIds): Collection
    {
        $penghalang = [...MatriksStatusPengajuan::statusAktif(), KodeStatusPengajuan::DISETUJUI];

        return PengajuanAhliWaris::whereIn('veteran_id', collect($veteranIds)->all())
            ->whereIn('status_pengajuan_id', array_map(fn ($k) => StatusPengajuan::idDari($k), $penghalang))
            ->with('status')
            ->get()
            ->keyBy('veteran_id');
    }

    /**
     * Tambah satu ahli waris ke pengajuan (A-06: satu pengajuan bisa memuat beberapa ahli waris).
     * Data orang disimpan per NIK di tabel ahli_waris. Bila NIK sudah ada, datanya diperbarui dengan isian terbaru.
     *
     * @param  array{nik: string, nama: string, tanggal_lahir: string, alamat: string, hubungan_keluarga_id: int}  $data
     */
    public function tambahAhliWaris(PengajuanAhliWaris $pengajuan, array $data): DetailPengajuanAhliWaris
    {
        // NIK dibaca langsung dari tabel cavet. Relasi veteran.cavet bisa sudah dimuat Policy dengan kolom
        // terbatas (tanpa nik), sehingga loadMissing tidak memuat ulang dan perbandingan selalu lolos.
        $nikVeteran = Cavet::whereKey($pengajuan->veteran->cavet_id)->value('nik');

        if ($data['nik'] === $nikVeteran) {
            throw ValidationException::withMessages(['nik' => 'NIK ahli waris tidak boleh sama dengan NIK veteran.']);
        }

        return DB::transaction(function () use ($pengajuan, $data) {
            $ahliWaris = AhliWaris::updateOrCreate(
                ['nik' => $data['nik']],
                ['nama' => $data['nama'], 'tanggal_lahir' => $data['tanggal_lahir'], 'alamat' => $data['alamat']],
            );

            $sudahAda = DetailPengajuanAhliWaris::where('pengajuan_ahli_waris_id', $pengajuan->id)
                ->where('ahli_waris_id', $ahliWaris->id)
                ->exists();

            if ($sudahAda) {
                throw ValidationException::withMessages(['nik' => 'Ahli waris dengan NIK ini sudah ada di pengajuan.']);
            }

            return DetailPengajuanAhliWaris::create([
                'pengajuan_ahli_waris_id' => $pengajuan->id,
                'ahli_waris_id' => $ahliWaris->id,
                'hubungan_keluarga_id' => $data['hubungan_keluarga_id'],
            ]);
        });
    }

    // Lepas ahli waris dari pengajuan. Data orangnya tetap ada karena bisa dipakai pengajuan lain.
    public function hapusAhliWaris(DetailPengajuanAhliWaris $detail): void
    {
        $detail->delete();
    }

    public function ubahTanggalMeninggal(PengajuanAhliWaris $pengajuan, ?string $tanggal): PengajuanAhliWaris
    {
        $pengajuan->update(['tanggal_meninggal' => $tanggal]);

        return $pengajuan;
    }

    /**
     * Simpan berkas ke disk privat. Satu berkas per jenis dokumen, unggah ulang menggantikan berkas lama.
     */
    public function unggahDokumen(PengajuanAhliWaris $pengajuan, int $jenisDokumenId, UploadedFile $berkas): DokumenPengajuan
    {
        $namaDisk = config('sisdavet.disk_dokumen');
        $path = $berkas->store("pengajuan/{$pengajuan->id}", $namaDisk);

        // Disk memakai throw=false: gagal simpan hanya mengembalikan false. Tanpa cek ini
        // baris dokumen tetap tersimpan dengan path "0" dan unggahan tampak berhasil.
        if ($path === false) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas gagal disimpan ke penyimpanan. Coba lagi atau hubungi Admin Pusat.',
            ]);
        }

        try {
            [$dokumen, $pathLama] = DB::transaction(function () use ($pengajuan, $jenisDokumenId, $berkas, $path) {
                $lama = DokumenPengajuan::where('pengajuan_ahli_waris_id', $pengajuan->id)
                    ->where('jenis_dokumen_id', $jenisDokumenId)
                    ->lockForUpdate()
                    ->first();

                $dokumen = DokumenPengajuan::updateOrCreate(
                    ['pengajuan_ahli_waris_id' => $pengajuan->id, 'jenis_dokumen_id' => $jenisDokumenId],
                    [
                        'nama_file' => mb_substr($berkas->getClientOriginalName(), 0, 255),
                        'path' => $path,
                        'mime_type' => $berkas->getMimeType(),
                        'ukuran' => $berkas->getSize(),
                    ],
                );

                return [$dokumen, $lama?->path];
            });
        } catch (Throwable $e) {
            // Basis data gagal: berkas baru dibuang agar tidak ada berkas yatim.
            Storage::disk($namaDisk)->delete($path);
            throw $e;
        }

        if ($pathLama && $pathLama !== $path) {
            Storage::disk($namaDisk)->delete($pathLama);
        }

        return $dokumen;
    }

    /*
    |--------------------------------------------------------------------------
    | Verifikasi TP-II dan TP-I (FR-019, FR-022)
    |--------------------------------------------------------------------------
    */

    // TP-II meneruskan DRAFT ke TP-I. Tanggal meninggal, ahli waris, dan dokumen wajib harus lengkap.
    public function teruskanTp2(PengajuanAhliWaris $pengajuan, Pengguna $pengguna, bool $ttdAtasan): PengajuanAhliWaris
    {
        $this->pastikanTtdAtasan($ttdAtasan);

        return $this->ubahStatus($pengajuan, $pengguna, KodeStatusPengajuan::DIAJUKAN_KE_TP1, function (PengajuanAhliWaris $terkunci) use ($pengguna) {
            $this->pastikanLengkap($terkunci);
            $this->catatVerifikasi($terkunci, $pengguna);
        }, asalHarus: KodeStatusPengajuan::DRAFT);
    }

    public function teruskanTp1(PengajuanAhliWaris $pengajuan, Pengguna $pengguna, bool $ttdAtasan): PengajuanAhliWaris
    {
        $this->pastikanTtdAtasan($ttdAtasan);

        return $this->ubahStatus($pengajuan, $pengguna, KodeStatusPengajuan::DITERUSKAN_KE_PUSAT, function (PengajuanAhliWaris $terkunci) use ($pengguna) {
            $this->catatVerifikasi($terkunci, $pengguna);
        }, asalHarus: KodeStatusPengajuan::DIAJUKAN_KE_TP1);
    }

    // Kembalikan dengan catatan dan batas 14 hari kerja (FR-019, FR-022). TODO validasi: Q-16
    public function kembalikan(PengajuanAhliWaris $pengajuan, Pengguna $pengguna, bool $ttdAtasan, string $catatan): PengajuanAhliWaris
    {
        $this->pastikanTtdAtasan($ttdAtasan);
        $this->pastikanCatatan($catatan);

        $batas = HariKerja::tambah(Carbon::today(), config('sisdavet.batas_perbaikan_hari_kerja'));

        return $this->ubahStatus($pengajuan, $pengguna, KodeStatusPengajuan::DIKEMBALIKAN, function (PengajuanAhliWaris $terkunci) use ($pengguna) {
            $this->catatVerifikasi($terkunci, $pengguna);
        }, catatan: $catatan, batas: $batas);
    }

    /**
     * Tolak oleh TP-II atau TP-I dengan catatan. Dari antrean perlu centang tanda tangan atasan.
     * Dari DIKEMBALIKAN hanya bila batas perbaikan sudah lewat, tanpa centang. TODO validasi: Q-04
     */
    public function tolak(PengajuanAhliWaris $pengajuan, Pengguna $pengguna, bool $ttdAtasan, string $catatan): PengajuanAhliWaris
    {
        $this->pastikanCatatan($catatan);

        return $this->ubahStatus($pengajuan, $pengguna, KodeStatusPengajuan::DITOLAK, function (PengajuanAhliWaris $terkunci) use ($pengguna, $ttdAtasan) {
            if ($terkunci->status->kode === KodeStatusPengajuan::DIKEMBALIKAN) {
                $batas = $terkunci->riwayatTerakhir->batas_perbaikan;
                if ($batas === null || ! HariKerja::lewatBatas($batas)) {
                    throw ValidationException::withMessages([
                        'status' => 'Pengajuan yang dikembalikan baru dapat ditolak setelah batas perbaikan '
                            .$batas?->translatedFormat('j F Y').' terlampaui.',
                    ]);
                }
            } elseif ($terkunci->status->kode === KodeStatusPengajuan::DITERUSKAN_KE_PUSAT) {
                // Penolakan Pusat lewat tetapkan(), bukan lewat jalur verifikasi TP.
                $this->tolakTransisi($terkunci->status->kode, KodeStatusPengajuan::DITOLAK);
            } else {
                $this->pastikanTtdAtasan($ttdAtasan);
                $this->catatVerifikasi($terkunci, $pengguna);
            }
        }, catatan: $catatan);
    }

    // TP-II mengajukan ulang pengajuan DIKEMBALIKAN ke TP-I dalam batas perbaikan.
    // TODO validasi: perlu dicek ke Pusvet apakah ajukan ulang harus melewati centang TP-II
    public function ajukanUlang(PengajuanAhliWaris $pengajuan, Pengguna $pengguna): PengajuanAhliWaris
    {
        return $this->ubahStatus($pengajuan, $pengguna, KodeStatusPengajuan::DIAJUKAN_KE_TP1, function (PengajuanAhliWaris $terkunci) {
            $batas = $terkunci->riwayatTerakhir->batas_perbaikan;
            if ($batas !== null && HariKerja::lewatBatas($batas)) {
                throw ValidationException::withMessages([
                    'status' => 'Batas perbaikan '.$batas->translatedFormat('j F Y').' sudah terlampaui. Pengajuan tidak dapat diajukan ulang.',
                ]);
            }
            $this->pastikanLengkap($terkunci);
        }, asalHarus: KodeStatusPengajuan::DIKEMBALIKAN);
    }

    /*
    |--------------------------------------------------------------------------
    | Penetapan Pusat (FR-020)
    |--------------------------------------------------------------------------
    */

    /**
     * Admin Pusat mencatat hasil sidang. Pusat tidak mengembalikan berkas (BR-22).
     * DISETUJUI: tanggal meninggal disalin ke veteran dan status veteran menjadi meninggal,
     * dalam transaksi yang sama dengan perubahan status dan riwayat (D-5).
     * DITOLAK: alasan disimpan di pengajuan_ahli_waris.catatan dan hanya terlihat Admin Pusat,
     * mengikuti pola alasan TMS (BR-06). Catatan riwayat dikosongkan.
     */
    // TODO validasi: Q-19 (kapan status veteran menjadi meninggal, siapa yang boleh melihat alasan penolakan)
    public function tetapkan(PengajuanAhliWaris $pengajuan, Pengguna $pengguna, KodeStatusPengajuan $hasil, ?string $alasan): PengajuanAhliWaris
    {
        if (! in_array($hasil, [KodeStatusPengajuan::DISETUJUI, KodeStatusPengajuan::DITOLAK], true)) {
            throw ValidationException::withMessages(['hasil' => 'Pilih hasil Disetujui atau Ditolak.']);
        }

        $alasan = trim((string) $alasan);
        if ($hasil === KodeStatusPengajuan::DITOLAK && $alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan penolakan wajib diisi.']);
        }

        return $this->ubahStatus($pengajuan, $pengguna, $hasil, function (PengajuanAhliWaris $terkunci) use ($hasil, $alasan) {
            if ($hasil === KodeStatusPengajuan::DITOLAK) {
                $terkunci->update(['catatan' => $alasan]);

                return;
            }

            if ($terkunci->tanggal_meninggal === null) {
                throw ValidationException::withMessages(['status' => 'Tanggal meninggal pada pengajuan belum diisi.']);
            }

            Veteran::whereKey($terkunci->veteran_id)->lockForUpdate()->firstOrFail()->update([
                'hidup' => false,
                'tanggal_meninggal' => $terkunci->tanggal_meninggal,
            ]);
        }, asalHarus: KodeStatusPengajuan::DITERUSKAN_KE_PUSAT);
    }

    /**
     * Daftar kekurangan sebelum Teruskan atau Ajukan ulang (FR-018, FR-019).
     * Dokumen wajib mengikuti kolom jenis_dokumen.wajib. TODO validasi: Q-19
     *
     * @return string[]
     */
    public function kekurangan(PengajuanAhliWaris $pengajuan): array
    {
        $kurang = [];

        if ($pengajuan->tanggal_meninggal === null) {
            $kurang[] = 'Tanggal meninggal veteran belum diisi.';
        }
        if (! $pengajuan->detail()->exists()) {
            $kurang[] = 'Belum ada ahli waris.';
        }

        $dokumenBelumAda = JenisDokumen::where('peruntukan', PeruntukanDokumen::AHLI_WARIS)
            ->where('wajib', true)
            ->whereNotIn('id', DokumenPengajuan::where('pengajuan_ahli_waris_id', $pengajuan->id)->select('jenis_dokumen_id'))
            ->orderBy('id')
            ->pluck('nama');

        if ($dokumenBelumAda->isNotEmpty()) {
            $kurang[] = 'Dokumen wajib belum diunggah: '.$dokumenBelumAda->implode(', ').'.';
        }

        return $kurang;
    }

    /**
     * Satu-satunya jalan mengubah status pengajuan. Baris pengajuan dikunci, status asal dibaca ulang,
     * transisi dicek terhadap matriks PRD dan cakupan satuan, lalu status dan satu baris riwayat
     * ditulis dalam satu transaksi (FR-021).
     *
     * @param  callable(PengajuanAhliWaris): void|null  $syarat  pemeriksaan dan penulisan tambahan di dalam transaksi
     */
    public function ubahStatus(
        PengajuanAhliWaris $pengajuan,
        Pengguna $pengguna,
        KodeStatusPengajuan $tujuan,
        ?callable $syarat = null,
        ?string $catatan = null,
        ?Carbon $batas = null,
        ?KodeStatusPengajuan $asalHarus = null,
    ): PengajuanAhliWaris {
        return DB::transaction(function () use ($pengajuan, $pengguna, $tujuan, $syarat, $catatan, $batas, $asalHarus) {
            $terkunci = PengajuanAhliWaris::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();
            $terkunci->load('status', 'riwayatTerakhir', 'veteran.cavet:id,satuan_id');
            $asal = $terkunci->status->kode;

            if ($asalHarus !== null && $asal !== $asalHarus) {
                $this->tolakTransisi($asal, $tujuan);
            }
            $this->pastikanTransisi($terkunci, $pengguna, $tujuan);

            if ($syarat) {
                $syarat($terkunci);
            }

            $idTujuan = StatusPengajuan::idDari($tujuan);
            $idAsal = $terkunci->status_pengajuan_id;
            $terkunci->update(['status_pengajuan_id' => $idTujuan]);

            RiwayatStatusPengajuan::create([
                'pengajuan_ahli_waris_id' => $terkunci->id,
                'status_asal_id' => $idAsal,
                'status_tujuan_id' => $idTujuan,
                'pengguna_id' => $pengguna->id,
                'catatan' => $catatan,
                'batas_perbaikan' => $batas,
            ]);

            return $terkunci->refresh();
        });
    }

    // Transisi harus ada di matriks untuk peran pelaku, dan pengajuan harus dalam cakupan satuannya.
    private function pastikanTransisi(PengajuanAhliWaris $pengajuan, Pengguna $pengguna, KodeStatusPengajuan $tujuan): void
    {
        $ids = $pengguna->satuanTerjangkauIds();
        $dalamCakupan = $ids === null || in_array($pengajuan->satuanPendaftarId(), $ids, true);

        if (! $dalamCakupan || ! MatriksStatusPengajuan::boleh($pengajuan->status->kode, $tujuan, $pengguna->kodePeran())) {
            $this->tolakTransisi($pengajuan->status->kode, $tujuan);
        }
    }

    private function tolakTransisi(KodeStatusPengajuan $asal, KodeStatusPengajuan $tujuan): never
    {
        throw ValidationException::withMessages([
            'status' => "Perubahan status dari {$asal->label()} ke {$tujuan->label()} tidak diizinkan untuk Anda. Muat ulang halaman untuk melihat status terbaru.",
        ]);
    }

    private function pastikanLengkap(PengajuanAhliWaris $pengajuan): void
    {
        $kurang = $this->kekurangan($pengajuan);
        if ($kurang !== []) {
            throw ValidationException::withMessages(['kelengkapan' => $kurang]);
        }
    }

    private function pastikanTtdAtasan(bool $ttdAtasan): void
    {
        if (! $ttdAtasan) {
            throw ValidationException::withMessages([
                'ttd_atasan' => 'Centang tanda tangan atasan pada berkas fisik terlebih dahulu.',
            ]);
        }
    }

    private function pastikanCatatan(string $catatan): void
    {
        if (trim($catatan) === '') {
            throw ValidationException::withMessages(['catatan' => 'Catatan wajib diisi.']);
        }
    }

    // Checklist tanda tangan atasan per tingkat (A-10). TODO validasi: Q-15
    private function catatVerifikasi(PengajuanAhliWaris $pengajuan, Pengguna $pengguna): void
    {
        VerifikasiPengajuan::create([
            'pengajuan_ahli_waris_id' => $pengajuan->id,
            'pengguna_id' => $pengguna->id,
            'tingkat' => $pengguna->kodePeran() === KodePeran::TP1 ? TingkatVerifikasi::TP1 : TingkatVerifikasi::TP2,
            'ttd_atasan' => true,
        ]);
    }
}
