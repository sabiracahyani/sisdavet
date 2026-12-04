<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifikasi_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_ahli_waris_id')->constrained('pengajuan_ahli_waris');
            $table->foreignId('pengguna_id')->constrained('pengguna');
            // Nilai App\Enums\TingkatVerifikasi: TP2, TP1.
            $table->string('tingkat', 5);
            // TODO validasi: Q-15
            $table->boolean('ttd_atasan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_pengajuan');
    }
};
