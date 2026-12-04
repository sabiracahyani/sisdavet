<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penetapan_cavet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cavet_id')->unique()->constrained('cavet');
            $table->foreignId('pengguna_id')->constrained('pengguna');
            // Nilai App\Enums\HasilPenetapan: MS, TMS.
            $table->string('hasil', 5);
            // TODO validasi: Q-05 (data sidang)
            $table->date('tanggal_sidang');
            $table->string('nomor_berita_acara', 100);
            // Hanya boleh dibaca Admin Pusat (BR-06).
            $table->text('alasan_tms')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penetapan_cavet');
    }
};
