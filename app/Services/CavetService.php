<?php

namespace App\Services;

use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\DokumenCavet;
use App\Models\Pengguna;
use App\Models\RiwayatStatusCavet;
use App\Models\StatusCavet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Proses data cavet tahap DRAFT: daftar, ubah, hapus, unggah dokumen.
 * Perpindahan status verifikasi ada di sprint berikutnya.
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
