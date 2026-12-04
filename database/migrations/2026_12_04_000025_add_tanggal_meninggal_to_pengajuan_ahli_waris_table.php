<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan D-5 (4 Desember 2026): tanggal meninggal diisi TP-II pada pengajuan ahli waris
 * dan ikut diverifikasi. Baru disalin ke veteran saat Pusat mencatat DISETUJUI.
 * Boleh kosong di basis data, wajib saat Teruskan TP-II.
 */
// TODO validasi: Q-19
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_ahli_waris', function (Blueprint $table) {
            $table->date('tanggal_meninggal')->nullable()->after('status_pengajuan_id');
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_ahli_waris', function (Blueprint $table) {
            $table->dropColumn('tanggal_meninggal');
        });
    }
};
