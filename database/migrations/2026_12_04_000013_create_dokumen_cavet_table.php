<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_cavet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cavet_id')->constrained('cavet');
            $table->foreignId('jenis_dokumen_id')->constrained('jenis_dokumen');
            $table->string('nama_file', 255);
            // Lokasi di disk privat, bukan URL publik.
            $table->string('path', 500);
            $table->string('mime_type', 100);
            $table->integer('ukuran');
            $table->timestamps();

            $table->index('cavet_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_cavet');
    }
};
