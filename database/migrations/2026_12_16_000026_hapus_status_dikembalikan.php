<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Revisi alur hasil wawancara Pusvet (PRD 1.2, Desember 2026): berkas tidak lagi dikembalikan
 * untuk diperbaiki. Berkas yang salah ditolak, lalu diajukan kembali sebagai cavet atau pengajuan baru.
 *
 * Migration ini menghapus status DIKEMBALIKAN dan kolom batas_perbaikan dari basis data yang sudah ada.
 * Pada instalasi baru status itu tidak pernah dibuat (status diisi dari enum), jadi hanya kolomnya yang dibuang.
 *
 * Data uji yang pernah melewati status DIKEMBALIKAN dihapus seluruhnya atas keputusan penulis, karena
 * riwayatnya merujuk ke status yang tidak ada lagi. Semua data itu fiktif (uji black box 12 Desember 2026).
 * Bila cavet yang dihapus sudah MS, data veteran dan pengajuan ahli warisnya ikut terhapus. NPV-nya tidak
 * dipakai ulang karena urutan_npv tidak diubah. Bila pengajuan DISETUJUI ikut terhapus, status meninggal
 * yang disalin dari pengajuan itu (D-5) dikembalikan agar data veteran tetap konsisten.
 */
return new class extends Migration
{
    public function up(): void
    {
        $idCavet = DB::table('status_cavet')->where('kode', 'DIKEMBALIKAN')->value('id');
        $idPengajuan = DB::table('status_pengajuan')->where('kode', 'DIKEMBALIKAN')->value('id');
        $berkas = [];

        if ($idCavet) {
            $cavet = DB::table('cavet')->where('status_cavet_id', $idCavet)->pluck('id')
                ->merge(DB::table('riwayat_status_cavet')
                    ->where(fn ($q) => $q->where('status_asal_id', $idCavet)->orWhere('status_tujuan_id', $idCavet))
                    ->pluck('cavet_id'))
                ->unique()->values();

            $veteran = DB::table('veteran')->whereIn('cavet_id', $cavet)->pluck('id');
            $pengajuanVeteran = DB::table('pengajuan_ahli_waris')->whereIn('veteran_id', $veteran)->pluck('id');

            $berkas = array_merge($berkas, $this->hapusPengajuan($pengajuanVeteran));

            $berkas = array_merge($berkas, DB::table('dokumen_cavet')->whereIn('cavet_id', $cavet)->pluck('path')->all());
            DB::table('veteran')->whereIn('id', $veteran)->delete();
            foreach (['dokumen_cavet', 'riwayat_status_cavet', 'verifikasi_cavet', 'penetapan_cavet'] as $tabel) {
                DB::table($tabel)->whereIn('cavet_id', $cavet)->delete();
            }
            DB::table('cavet')->whereIn('id', $cavet)->delete();

            DB::table('status_cavet')->where('id', $idCavet)->delete();
        }

        if ($idPengajuan) {
            $pengajuan = DB::table('pengajuan_ahli_waris')->where('status_pengajuan_id', $idPengajuan)->pluck('id')
                ->merge(DB::table('riwayat_status_pengajuan')
                    ->where(fn ($q) => $q->where('status_asal_id', $idPengajuan)->orWhere('status_tujuan_id', $idPengajuan))
                    ->pluck('pengajuan_ahli_waris_id'))
                ->unique()->values();

            $berkas = array_merge($berkas, $this->hapusPengajuan($pengajuan));

            DB::table('status_pengajuan')->where('id', $idPengajuan)->delete();
        }

        foreach (['riwayat_status_cavet', 'riwayat_status_pengajuan'] as $tabel) {
            if (Schema::hasColumn($tabel, 'batas_perbaikan')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn('batas_perbaikan'));
            }
        }

        // Berkas di disk dihapus terakhir dan tanpa menggagalkan migration: berkas yatim tidak merusak data,
        // sedangkan disk produksi bisa saja tidak terjangkau dari mesin yang menjalankan migration.
        foreach ($berkas as $path) {
            try {
                Storage::disk(config('sisdavet.disk_dokumen'))->delete($path);
            } catch (Throwable) {
                // Abaikan.
            }
        }
    }

    /**
     * Hapus pengajuan beserta turunannya. Mengembalikan path berkas dokumennya.
     *
     * @return string[]
     */
    private function hapusPengajuan($idPengajuan): array
    {
        if ($idPengajuan->isEmpty()) {
            return [];
        }

        $disetujui = DB::table('status_pengajuan')->where('kode', 'DISETUJUI')->value('id');

        // Pengajuan DISETUJUI pernah menyalin tanggal meninggal ke veteran (D-5). Salinan itu dibatalkan
        // bila tidak ada pengajuan DISETUJUI lain untuk veteran yang sama.
        $pengajuanSetuju = DB::table('pengajuan_ahli_waris')
            ->whereIn('id', $idPengajuan)->where('status_pengajuan_id', $disetujui)
            ->get(['id', 'veteran_id', 'tanggal_meninggal']);

        foreach ($pengajuanSetuju as $p) {
            $adaLain = DB::table('pengajuan_ahli_waris')
                ->where('veteran_id', $p->veteran_id)->where('status_pengajuan_id', $disetujui)
                ->whereNotIn('id', $idPengajuan)->exists();

            if (! $adaLain) {
                DB::table('veteran')->where('id', $p->veteran_id)->where('tanggal_meninggal', $p->tanggal_meninggal)
                    ->update(['hidup' => true, 'tanggal_meninggal' => null, 'updated_at' => now()]);
            }
        }

        $berkas = DB::table('dokumen_pengajuan')->whereIn('pengajuan_ahli_waris_id', $idPengajuan)->pluck('path')->all();
        $ahliWaris = DB::table('detail_pengajuan_ahli_waris')->whereIn('pengajuan_ahli_waris_id', $idPengajuan)->pluck('ahli_waris_id');

        foreach (['detail_pengajuan_ahli_waris', 'dokumen_pengajuan', 'riwayat_status_pengajuan', 'verifikasi_pengajuan'] as $tabel) {
            DB::table($tabel)->whereIn('pengajuan_ahli_waris_id', $idPengajuan)->delete();
        }
        DB::table('pengajuan_ahli_waris')->whereIn('id', $idPengajuan)->delete();

        // Data orang ahli waris hanya dihapus bila tidak dipakai pengajuan lain.
        DB::table('ahli_waris')->whereIn('id', $ahliWaris)
            ->whereNotIn('id', DB::table('detail_pengajuan_ahli_waris')->select('ahli_waris_id'))
            ->delete();

        return $berkas;
    }

    // Data yang terhapus tidak dapat dipulihkan. Turun hanya mengembalikan kolom.
    public function down(): void
    {
        foreach (['riwayat_status_cavet', 'riwayat_status_pengajuan'] as $tabel) {
            if (! Schema::hasColumn($tabel, 'batas_perbaikan')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->date('batas_perbaikan')->nullable()->after('catatan'));
            }
        }
    }
};
