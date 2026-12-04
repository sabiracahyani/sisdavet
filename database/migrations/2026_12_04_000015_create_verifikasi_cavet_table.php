<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifikasi_cavet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cavet_id')->constrained('cavet');
            $table->foreignId('pengguna_id')->constrained('pengguna');
            // Nilai App\Enums\TingkatVerifikasi: TP2, TP1.
            $table->string('tingkat', 5);
            // Checklist tanda tangan atasan pada berkas fisik (A-10).
            // TODO validasi: Q-15
            $table->boolean('ttd_atasan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_cavet');
    }
};
