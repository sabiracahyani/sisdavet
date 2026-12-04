<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel riwayat hanya bertambah. Tanpa updated_at.
        Schema::create('riwayat_status_cavet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cavet_id')->constrained('cavet');
            // Null untuk baris pertama (cavet baru dibuat).
            $table->foreignId('status_asal_id')->nullable()->constrained('status_cavet');
            $table->foreignId('status_tujuan_id')->constrained('status_cavet');
            $table->foreignId('pengguna_id')->constrained('pengguna');
            $table->text('catatan')->nullable();
            // Terisi saat pengembalian (14 hari kerja).
            $table->date('batas_perbaikan')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['cavet_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_cavet');
    }
};
