<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel riwayat hanya bertambah. Tanpa updated_at.
        Schema::create('riwayat_status_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_ahli_waris_id')->constrained('pengajuan_ahli_waris');
            $table->foreignId('status_asal_id')->nullable()->constrained('status_pengajuan');
            $table->foreignId('status_tujuan_id')->constrained('status_pengajuan');
            $table->foreignId('pengguna_id')->constrained('pengguna');
            $table->text('catatan')->nullable();
            $table->date('batas_perbaikan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // Nama indeks pendek karena batas 63 karakter PostgreSQL.
            $table->index(['pengajuan_ahli_waris_id', 'created_at'], 'riwayat_status_pengajuan_induk_waktu_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_pengajuan');
    }
};
