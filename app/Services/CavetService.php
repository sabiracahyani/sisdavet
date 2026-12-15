<?php

namespace App\Services;

use App\Enums\KodePeran;
use App\Enums\KodeStatusCavet;
use App\Enums\PeruntukanDokumen;
use App\Enums\TingkatVerifikasi;
use App\Models\Cavet;
use App\Models\DokumenCavet;
use App\Models\JenisDokumen;
use App\Models\Pengguna;
use App\Models\RiwayatStatusCavet;
use App\Models\StatusCavet;
use App\Models\VerifikasiCavet;
use App\Support\HariKerja;
use App\Support\MatriksStatusCavet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Proses data cavet: daftar, ubah, hapus, unggah dokumen, dan perpindahan status verifikasi.
 * Setiap perubahan status lewat ubahStatus() agar selalu sesuai matriks dan tercatat di riwayat.
 */
class CavetService
{
    /**
     * Daftarkan cavet baru sebagai DRAFT bersama satu baris riwayat (FR-003, FR-021).
     */
    public function daftar(Pengguna $pengguna, array $data): Cavet
    {
        $this->pastikanNikBolehDipakai($data['nik']);

        return $this->tanganiNikGanda(fn () => DB::transaction(function () use ($pengguna, $data) {
            $draft = StatusCavet::idDari(KodeStatusCavet::DRAFT);

            $cavet = Cavet::create([
                ...$data,
                'satuan_id' => $pengguna->satuan_id,
                'status_cavet_id' => $draft,
            ]);

            RiwayatStatusCavet::create([
                'cavet_id' => $cavet->id,
                'status_asal_id' => null,
                'status_tujuan_id' => $draft,
                'pengguna_id' => $pengguna->id,
            ]);

            return $cavet;
        }));
    }

    /**
     * Ubah isian cavet. Status dan satuan tidak berubah, jadi tidak ada baris riwayat.
     */
    public function ubah(Cavet $cavet, array $data): Cavet
    {
        if ($data['nik'] !== $cavet->nik) {
            $this->pastikanNikBolehDipakai($data['nik'], $cavet->id);
        }

        return $this->tanganiNikGanda(function () use ($cavet, $data) {
            $cavet->update($data);

            return $cavet;
        });
    }

    // Soft delete. Policy sudah memastikan status DRAFT (BR-10).
    public function hapus(Cavet $cavet): void
    {
        $cavet->delete();
    }

    /**
     * Simpan berkas ke disk privat. Satu berkas per jenis dokumen.
     * Unggah ulang jenis yang sama menggantikan berkas lama.
     */
    public function unggahDokumen(Cavet $cavet, int $jenisDokumenId, UploadedFile $berkas): DokumenCavet
    {
        $namaDisk = config('sisdavet.disk_dokumen');
        $path = $berkas->store("cavet/{$cavet->id}", $namaDisk);

        // Disk memakai throw=false: gagal simpan hanya mengembalikan false. Tanpa cek ini
        // baris dokumen tetap tersimpan dengan path "0" dan unggahan tampak berhasil.
        if ($path === false) {
            throw ValidationException::withMessages([
                'berkas' => 'Berkas gagal disimpan ke penyimpanan. Coba lagi atau hubungi Admin Pusat.',
            ]);
        }

        try {
            [$dokumen, $pathLama] = DB::transaction(function () use ($cavet, $jenisDokumenId, $berkas, $path) {
                $lama = DokumenCavet::where('cavet_id', $cavet->id)
                    ->where('jenis_dokumen_id', $jenisDokumenId)
                    ->lockForUpdate()
                    ->first();

                $dokumen = DokumenCavet::updateOrCreate(
                    ['cavet_id' => $cavet->id, 'jenis_dokumen_id' => $jenisDokumenId],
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

        // Berkas lama dihapus setelah transaksi berhasil.
        if ($pathLama && $pathLama !== $path) {
            Storage::disk($namaDisk)->delete($pathLama);
        }

        return $dokumen;
    }

    /*
    |--------------------------------------------------------------------------
    | Verifikasi TP-II dan TP-I (FR-006, FR-009, FR-010, FR-011, FR-022)
    |--------------------------------------------------------------------------
    */

    /**
     * TP-II meneruskan DRAFT ke TP-I. Isian dan dokumen wajib harus lengkap.
     */
    public function teruskanTp2(Cavet $cavet, Pengguna $pengguna, bool $ttdAtasan): Cavet
    {
        $this->pastikanTtdAtasan($ttdAtasan);

        return $this->ubahStatus($cavet, $pengguna, KodeStatusCavet::DIAJUKAN_KE_TP1, function (Cavet $terkunci) use ($pengguna) {
            $this->pastikanLengkap($terkunci);
            $this->catatVerifikasi($terkunci, $pengguna);
        }, asalHarus: KodeStatusCavet::DRAFT);
    }

    /**
     * Admin Pusat menyelesaikan verifikasi akhir sebelum sidang (FR-012).
     * Pusat tidak mengembalikan berkas (BR-05), jadi hanya ada satu jalan keluar.
     */
    public function selesaikanVerifikasiAkhir(Cavet $cavet, Pengguna $pengguna): Cavet
    {
        return $this->ubahStatus($cavet, $pengguna, KodeStatusCavet::MENUNGGU_PENETAPAN, asalHarus: KodeStatusCavet::DITERUSKAN_KE_PUSAT);
    }

    /**
     * TP-I meneruskan ke Pusat dengan mengunggah FV-7. TODO validasi: Q-14
     * FV-7 disimpan lebih dulu. Bila perubahan status gagal, FV-7 tetap tertaut sebagai dokumen.
     */
    public function teruskanTp1(Cavet $cavet, Pengguna $pengguna, bool $ttdAtasan, UploadedFile $fv7): Cavet
    {
        $this->pastikanTtdAtasan($ttdAtasan);
        $this->pastikanTransisi($cavet, $pengguna, KodeStatusCavet::DITERUSKAN_KE_PUSAT);

        $this->unggahDokumen($cavet, JenisDokumen::where('nama', JenisDokumen::NAMA_FV7)->value('id'), $fv7);

        return $this->ubahStatus($cavet, $pengguna, KodeStatusCavet::DITERUSKAN_KE_PUSAT, function (Cavet $terkunci) use ($pengguna) {
            $this->catatVerifikasi($terkunci, $pengguna);
        });
    }

    /**
     * Kembalikan berkas dengan catatan dan batas 14 hari kerja (BR-03).
     * TP-II mengembalikan ke pemohon, TP-I mengembalikan ke TP-II. TODO validasi: Q-16
     */
    public function kembalikan(Cavet $cavet, Pengguna $pengguna, bool $ttdAtasan, string $catatan): Cavet
    {
        $this->pastikanTtdAtasan($ttdAtasan);
        $this->pastikanCatatan($catatan);

        $batas = HariKerja::tambah(Carbon::today(), config('sisdavet.batas_perbaikan_hari_kerja'));

        return $this->ubahStatus($cavet, $pengguna, KodeStatusCavet::DIKEMBALIKAN, function (Cavet $terkunci) use ($pengguna) {
            $this->catatVerifikasi($terkunci, $pengguna);
        }, catatan: $catatan, batas: $batas);
    }

    /**
     * Tolak berkas dengan catatan (BR-04).
     * Dari antrean (DRAFT atau DIAJUKAN_KE_TP1) perlu centang tanda tangan atasan.
     * Dari DIKEMBALIKAN hanya bila batas perbaikan sudah lewat, tanpa centang. TODO validasi: Q-04
     */
    public function tolak(Cavet $cavet, Pengguna $pengguna, bool $ttdAtasan, string $catatan): Cavet
    {
        $this->pastikanCatatan($catatan);

        return $this->ubahStatus($cavet, $pengguna, KodeStatusCavet::DITOLAK, function (Cavet $terkunci) use ($pengguna, $ttdAtasan) {
            // Jalur ditentukan dari status yang sudah dikunci, bukan dari data halaman yang mungkin usang.
            if ($terkunci->status->kode === KodeStatusCavet::DIKEMBALIKAN) {
                $batas = $terkunci->riwayatTerakhir->batas_perbaikan;
                if ($batas === null || ! HariKerja::lewatBatas($batas)) {
                    throw ValidationException::withMessages([
                        'status' => 'Berkas yang dikembalikan baru dapat ditolak setelah batas perbaikan '
                            .$batas?->translatedFormat('j F Y').' terlampaui.',
                    ]);
                }
            } else {
                $this->pastikanTtdAtasan($ttdAtasan);
                $this->catatVerifikasi($terkunci, $pengguna);
            }
        }, catatan: $catatan);
    }

    /**
     * TP-II mengajukan ulang cavet DIKEMBALIKAN ke TP-I dalam batas perbaikan.
     * Sesuai matriks, langkah ini tidak memerlukan centang tanda tangan atasan TP-II lagi.
     */
    // TODO validasi: perlu dicek ke Pusvet apakah ajukan ulang harus melewati centang TP-II
    public function ajukanUlang(Cavet $cavet, Pengguna $pengguna): Cavet
    {
        return $this->ubahStatus($cavet, $pengguna, KodeStatusCavet::DIAJUKAN_KE_TP1, function (Cavet $terkunci) {
            $batas = $terkunci->riwayatTerakhir->batas_perbaikan;
            if ($batas !== null && HariKerja::lewatBatas($batas)) {
                throw ValidationException::withMessages([
                    'status' => 'Batas perbaikan '.$batas->translatedFormat('j F Y').' sudah terlampaui. Berkas tidak dapat diajukan ulang.',
                ]);
            }
            $this->pastikanLengkap($terkunci);
        }, asalHarus: KodeStatusCavet::DIKEMBALIKAN);
    }

    /**
     * Daftar kekurangan isian dan dokumen wajib sebelum Teruskan (FR-006).
     * Daftar dokumen wajib mengikuti kolom jenis_dokumen.wajib. TODO validasi: Q-13
     *
     * @return string[]
     */
    public function kekurangan(Cavet $cavet): array
    {
        $kurang = [];

        if ($cavet->usul_golongan_id === null) {
            $kurang[] = 'Usul golongan belum dipilih.';
        }
        if (blank($cavet->riwayat_perjuangan)) {
            $kurang[] = 'Riwayat perjuangan belum diisi.';
        }

        $dokumenBelumAda = JenisDokumen::where('peruntukan', PeruntukanDokumen::CAVET)
            ->where('wajib', true)
            ->whereNotIn('id', DokumenCavet::where('cavet_id', $cavet->id)->select('jenis_dokumen_id'))
            ->orderBy('id')
            ->pluck('nama');

        if ($dokumenBelumAda->isNotEmpty()) {
            $kurang[] = 'Dokumen wajib belum diunggah: '.$dokumenBelumAda->implode(', ').'.';
        }

        return $kurang;
    }

    /**
     * Satu-satunya jalan mengubah status cavet. Dipakai juga oleh PenetapanService.
     * Baris cavet dikunci, status asal dibaca ulang, transisi dicek terhadap matriks PRD,
     * lalu status dan satu baris riwayat ditulis dalam satu transaksi (FR-021).
     *
     * @param  callable(Cavet): void|null  $syarat  pemeriksaan dan penulisan tambahan di dalam transaksi
     */
    public function ubahStatus(
        Cavet $cavet,
        Pengguna $pengguna,
        KodeStatusCavet $tujuan,
        ?callable $syarat = null,
        ?string $catatan = null,
        ?Carbon $batas = null,
        ?KodeStatusCavet $asalHarus = null,
    ): Cavet {
        return DB::transaction(function () use ($cavet, $pengguna, $tujuan, $syarat, $catatan, $batas, $asalHarus) {
            $terkunci = Cavet::whereKey($cavet->id)->lockForUpdate()->firstOrFail();
            $terkunci->load('status', 'riwayatTerakhir');
            $asal = $terkunci->status->kode;

            if ($asalHarus !== null && $asal !== $asalHarus) {
                $this->tolakTransisi($asal, $tujuan);
            }
            $this->pastikanTransisi($terkunci, $pengguna, $tujuan);

            if ($syarat) {
                $syarat($terkunci);
            }

            $idTujuan = StatusCavet::idDari($tujuan);
            $idAsal = $terkunci->status_cavet_id;
            $terkunci->update(['status_cavet_id' => $idTujuan]);

            RiwayatStatusCavet::create([
                'cavet_id' => $terkunci->id,
                'status_asal_id' => $idAsal,
                'status_tujuan_id' => $idTujuan,
                'pengguna_id' => $pengguna->id,
                'catatan' => $catatan,
                'batas_perbaikan' => $batas,
            ]);

            return $terkunci->refresh();
        });
    }

    // Transisi harus ada di matriks untuk peran pelaku, dan cavet harus dalam cakupan satuannya.
    private function pastikanTransisi(Cavet $cavet, Pengguna $pengguna, KodeStatusCavet $tujuan): void
    {
        $cavet->loadMissing('status');
        $ids = $pengguna->satuanTerjangkauIds();
        $dalamCakupan = $ids === null || in_array($cavet->satuan_id, $ids, true);

        if (! $dalamCakupan || ! MatriksStatusCavet::boleh($cavet->status->kode, $tujuan, $pengguna->kodePeran())) {
            $this->tolakTransisi($cavet->status->kode, $tujuan);
        }
    }

    private function tolakTransisi(KodeStatusCavet $asal, KodeStatusCavet $tujuan): never
    {
        throw ValidationException::withMessages([
            'status' => "Perubahan status dari {$asal->label()} ke {$tujuan->label()} tidak diizinkan untuk Anda. Muat ulang halaman untuk melihat status terbaru.",
        ]);
    }

    private function pastikanLengkap(Cavet $cavet): void
    {
        $kurang = $this->kekurangan($cavet);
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
    private function catatVerifikasi(Cavet $cavet, Pengguna $pengguna): void
    {
        VerifikasiCavet::create([
            'cavet_id' => $cavet->id,
            'pengguna_id' => $pengguna->id,
            'tingkat' => $pengguna->kodePeran() === KodePeran::TP1 ? TingkatVerifikasi::TP1 : TingkatVerifikasi::TP2,
            'ttd_atasan' => true,
        ]);
    }

    /**
     * BR-09: NIK yang masih diproses atau sudah MS ditolak sambil menyebut status yang ada.
     * NIK dengan pendaftaran TMS atau DITOLAK boleh didaftarkan lagi.
     */
    // TODO validasi: Q-02
    public function pastikanNikBolehDipakai(string $nik, ?int $kecualiCavetId = null): void
    {
        $idBebas = array_map(
            fn (KodeStatusCavet $kode) => StatusCavet::idDari($kode),
            KodeStatusCavet::bolehDaftarUlang(),
        );

        $aktif = Cavet::where('nik', $nik)
            ->whereNotIn('status_cavet_id', $idBebas)
            ->when($kecualiCavetId, fn ($q) => $q->whereKeyNot($kecualiCavetId))
            ->with('status')
            ->first();

        if ($aktif) {
            throw ValidationException::withMessages([
                'nik' => "NIK ini sudah terdaftar dengan status {$aktif->status->kode->label()}. "
                    .'Pendaftaran baru hanya bisa bila pendaftaran sebelumnya berstatus Tidak memenuhi syarat atau Ditolak.',
            ]);
        }
    }

    /**
     * Indeks unik parsial cavet_nik_aktif_unique adalah pengaman terakhir bila dua pendaftaran
     * dengan NIK sama dikirim bersamaan. Galatnya diubah menjadi pesan pada isian NIK.
     */
    private function tanganiNikGanda(callable $proses): mixed
    {
        try {
            return $proses();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'nik' => 'NIK ini sedang dipakai pendaftaran lain yang masih diproses.',
            ]);
        }
    }
}
