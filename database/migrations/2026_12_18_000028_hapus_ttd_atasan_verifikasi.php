<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRD 1.4: checklist tanda tangan atasan dihapus. Tanda tangan pada berkas fisik (pemohon, saksi,
 * komandan, pejabat penerima pendaftaran, dan tim litring) diperiksa di luar sistem, dan dokumen yang
 * diunggah dianggap sudah lengkap tanda tangannya (A-10). Baris verifikasi tetap dicatat per tingkat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verifikasi_cavet', function (Blueprint $table) {
            $table->dropColumn('ttd_atasan');
        });

        Schema::table('verifikasi_pengajuan', function (Blueprint $table) {
            $table->dropColumn('ttd_atasan');
        });
    }

    // Kolom dikembalikan dengan nilai true: setiap baris lama tercatat setelah centang diwajibkan.
    public function down(): void
    {
        Schema::table('verifikasi_cavet', function (Blueprint $table) {
            $table->boolean('ttd_atasan')->default(true);
        });

        Schema::table('verifikasi_pengajuan', function (Blueprint $table) {
            $table->boolean('ttd_atasan')->default(true);
        });
    }
};
