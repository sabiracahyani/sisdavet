<?php

namespace App\Services;

use App\Enums\KodePeran;
use App\Enums\KodeStatusCavet;
use App\Enums\PeruntukanDokumen;
use App\Enums\TingkatVerifikasi;
use App\Models\AhliWaris;
use App\Models\AhliWarisCavet;
use App\Models\Cavet;
use App\Models\DokumenCavet;
use App\Models\Golongan;
use App\Models\HubunganKeluarga;
use App\Models\JenisDokumen;
use App\Models\JenisVeteran;
use App\Models\Pengguna;
use App\Models\Satuan;
use App\Models\RiwayatStatusCavet;
use App\Models\StatusCavet;
use App\Models\VerifikasiCavet;
use App\Support\MatriksStatusCavet;
use App\Support\NomorPendaftaran;
use App\Support\Penggolongan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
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
     * Nomor pendaftaran diberikan di transaksi yang sama (FR-023): baris satuan dikunci,
     * nomor urutnya dinaikkan, sehingga dua penyimpanan bersamaan tidak mendapat nomor yang sama.
     *
     * @param  array  $data  isian tervalidasi SimpanCavetRequest, dengan jenis_veteran_id sebagai predikat
     */
    public function daftar(Pengguna $pengguna, array $data): Cavet
    {
        $this->pastikanNikBolehDipakai($data['nik']);
        $data = $this->siapkanIsian($data);

        return $this->tanganiNikGanda(fn () => DB::transaction(function () use ($pengguna, $data) {
            $draft = StatusCavet::idDari(KodeStatusCavet::DRAFT);

            $satuan = Satuan::whereKey($pengguna->satuan_id)->lockForUpdate()->firstOrFail();
            if (blank($satuan->kode_pendaftaran)) {
                throw ValidationException::withMessages([
                    'nik' => "Satuan {$satuan->nama} belum memiliki kode tempat pendaftaran, sehingga nomor pendaftaran tidak dapat dibuat. Hubungi Admin Pusat.",
                ]);
            }
            $urut = $satuan->nomor_urut_pendaftaran + 1;
            $satuan->update(['nomor_urut_pendaftaran' => $urut]);

            $cavet = new Cavet([
                ...$data,
                'satuan_id' => $satuan->id,
                'status_cavet_id' => $draft,
                'nomor_urut_pendaftaran' => $urut,
            ]);
            $cavet->nomor_pendaftaran = NomorPendaftaran::untuk($cavet, $satuan->kode_pendaftaran);
            $cavet->save();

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
     * Nomor urut pendaftaran tetap. Bagian lain nomor disusun ulang bila kategori, provinsi,
     * atau tanggal pendaftaran berubah (FR-004).
     */
    public function ubah(Cavet $cavet, array $data): Cavet
    {
        if ($data['nik'] !== $cavet->nik) {
            $this->pastikanNikBolehDipakai($data['nik'], $cavet->id);
        }
        $data = $this->siapkanIsian($data);

        return $this->tanganiNikGanda(fn () => DB::transaction(function () use ($cavet, $data) {
            $cavet->fill($data);

            if ($cavet->nomor_urut_pendaftaran !== null && $cavet->isDirty(['kategori_id', 'provinsi_id', 'tanggal_pendaftaran'])) {
                $cavet->unsetRelation('kategori')->unsetRelation('provinsi');
                $cavet->nomor_pendaftaran = NomorPendaftaran::untuk($cavet, $cavet->satuan()->value('kode_pendaftaran'));
            }
            $cavet->save();

            // Ahli waris hanya untuk Anumerta. Bila predikat diganti, ahli waris yang sudah diisi dilepas.
            $cavet->unsetRelation('golongan');
            if (! $cavet->anumerta()) {
                $cavet->ahliWaris()->delete();
            }

            return $cavet;
        }));
    }

    /**
     * Ubah predikat dan masa bakti menjadi golongan (FR-024). Predikat tidak disimpan sebagai kolom,
     * karena jenis veteran diturunkan lewat golongan. Validasi batas masa bakti sudah dijalankan di
     * SimpanCavetRequest, pemeriksaan di sini hanya pengaman.
     */
    private function siapkanIsian(array $data): array
    {
        $jenis = JenisVeteran::findOrFail($data['jenis_veteran_id']);
        $kodeGolongan = Penggolongan::kodeGolongan(
            $jenis->kode,
            Penggolongan::totalBulan($data['masa_bakti_tahun'] ?? null, $data['masa_bakti_bulan'] ?? null),
        );

        if ($kodeGolongan === null) {
            throw ValidationException::withMessages([
                'masa_bakti_bulan' => 'Masa bakti belum mencapai golongan terendah ('.Penggolongan::batasTerendah($jenis->kode).').',
            ]);
        }

        unset($data['jenis_veteran_id']);
        $data['golongan_id'] = Golongan::where('jenis_veteran_id', $jenis->id)->where('kode', $kodeGolongan)->value('id');

        // Tanggal meninggal hanya untuk Anumerta.
        if (! $jenis->anumerta()) {
            $data['tanggal_meninggal'] = null;
        }

        return $data;
    }

    /**
     * Tambah satu ahli waris Cavet Anumerta (FR-025). Data orang disimpan per NIK di tabel ahli_waris,
     * sama seperti pengajuan ahli waris.
     *
     * @param  array{nik: string, nama: string, tanggal_lahir: string, alamat: string, hubungan_keluarga_id: int}  $data
     */
    public function tambahAhliWaris(Cavet $cavet, array $data): AhliWarisCavet
    {
        $cavet->loadMissing('golongan.jenisVeteran');
        $jenis = $cavet->golongan?->jenisVeteran;

        if (! $jenis?->anumerta()) {
            throw ValidationException::withMessages(['nik' => 'Ahli waris hanya diisi untuk cavet berpredikat Anumerta.']);
        }
        if ($data['nik'] === $cavet->nik) {
            throw ValidationException::withMessages(['nik' => 'NIK ahli waris tidak boleh sama dengan NIK pejuang.']);
        }
        // Pasal 8 Permenhan 10/2016: Anumerta PKRI tidak didaftarkan oleh orang tua (BR-30).
        $hubungan = HubunganKeluarga::findOrFail($data['hubungan_keluarga_id']);
        if ($jenis->kode === 'ANUMERTA_PKRI' && $hubungan->nama === HubunganKeluarga::NAMA_ORANG_TUA) {
            throw ValidationException::withMessages([
                'hubungan_keluarga_id' => 'Ahli waris Anumerta PKRI hanya suami atau istri dan anak kandung (Pasal 8 Permenhan 10/2016).',
            ]);
        }

        return DB::transaction(function () use ($cavet, $data) {
            $ahliWaris = AhliWaris::updateOrCreate(
                ['nik' => $data['nik']],
                ['nama' => $data['nama'], 'tanggal_lahir' => $data['tanggal_lahir'], 'alamat' => $data['alamat']],
            );

            if (AhliWarisCavet::where('cavet_id', $cavet->id)->where('ahli_waris_id', $ahliWaris->id)->exists()) {
                throw ValidationException::withMessages(['nik' => 'Ahli waris dengan NIK ini sudah ada di cavet.']);
            }

            return AhliWarisCavet::create([
                'cavet_id' => $cavet->id,
                'ahli_waris_id' => $ahliWaris->id,
                'hubungan_keluarga_id' => $data['hubungan_keluarga_id'],
            ]);
        });
    }

    // Lepas ahli waris dari cavet. Data orangnya tetap ada karena bisa dipakai pengajuan lain.
    public function hapusAhliWaris(AhliWarisCavet $ahliWaris): void
    {
        $ahliWaris->delete();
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
    | Verifikasi TP-II dan TP-I (FR-006, FR-009, FR-011)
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
     * Tolak berkas dengan catatan (BR-04). Berkas yang salah tidak dikembalikan untuk diperbaiki.
     * TP-II mendaftarkannya lagi sebagai cavet baru dengan NIK yang sama (BR-03, BR-09).
     */
    public function tolak(Cavet $cavet, Pengguna $pengguna, bool $ttdAtasan, string $catatan): Cavet
    {
        $this->pastikanTtdAtasan($ttdAtasan);
        $this->pastikanCatatan($catatan);

        return $this->ubahStatus($cavet, $pengguna, KodeStatusCavet::DITOLAK, function (Cavet $terkunci) use ($pengguna) {
            $this->catatVerifikasi($terkunci, $pengguna);
        }, catatan: $catatan);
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
        $cavet->loadMissing('golongan.jenisVeteran');
        $anumerta = $cavet->anumerta();

        if ($cavet->golongan_id === null) {
            $kurang[] = 'Predikat dan masa bakti belum lengkap, sehingga golongan belum dapat dihitung.';
        }
        if (blank($cavet->riwayat_perjuangan)) {
            $kurang[] = 'Riwayat perjuangan belum diisi.';
        }
        // Cavet Anumerta (FR-025).
        if ($anumerta && $cavet->tanggal_meninggal === null) {
            $kurang[] = 'Tanggal meninggal pejuang belum diisi.';
        }
        if ($anumerta && ! $cavet->ahliWaris()->exists()) {
            $kurang[] = 'Data ahli waris belum diisi.';
        }

        // Bagian A (wajib), bagian C bila Anumerta, dan surat Dukcapil bila NIK tidak cocok (FR-006, FR-027).
        $dokumenBelumAda = JenisDokumen::query()
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q
                    ->whereIn('peruntukan', $anumerta ? [PeruntukanDokumen::CAVET, PeruntukanDokumen::CAVET_ANUMERTA] : [PeruntukanDokumen::CAVET])
                    ->where('wajib', true))
                ->when(! $cavet->nikCocok(), fn ($q) => $q->orWhere('nama', JenisDokumen::NAMA_DUKCAPIL)))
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
        ?KodeStatusCavet $asalHarus = null,
    ): Cavet {
        return DB::transaction(function () use ($cavet, $pengguna, $tujuan, $syarat, $catatan, $asalHarus) {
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
    // Q-02 diputuskan Pusvet (Desember 2026): DITOLAK boleh didaftarkan ulang.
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
