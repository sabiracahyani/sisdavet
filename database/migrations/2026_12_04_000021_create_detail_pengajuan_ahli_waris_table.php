<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pengajuan_ahli_waris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_ahli_waris_id')->constrained('pengajuan_ahli_waris');
            $table->foreignId('ahli_waris_id')->constrained('ahli_waris');
            $table->foreignId('hubungan_keluarga_id')->constrained('hubungan_keluarga');
            $table->timestamps();

            // Nama indeks ditulis pendek karena PostgreSQL membatasi nama 63 karakter.
            $table->unique(['pengajuan_ahli_waris_id', 'ahli_waris_id'], 'detail_pengajuan_ahli_waris_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pengajuan_ahli_waris');
    }
};
