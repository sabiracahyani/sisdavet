<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satuan', function (Blueprint $table) {
            $table->id();
            // Induk null untuk Pusat. TP-II berinduk ke TP-I, TP-I berinduk ke Pusat (A-12).
            $table->foreignId('induk_id')->nullable()->constrained('satuan');
            // Null untuk Pusat.
            $table->foreignId('provinsi_id')->nullable()->constrained('provinsi');
            // Nilai App\Enums\TingkatSatuan: PUSAT, TP1, TP2.
            $table->string('tingkat', 10);
            $table->string('nama', 150);
            $table->timestamps();

            $table->index('induk_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satuan');
    }
};
