<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_ahli_waris_id')->constrained('pengajuan_ahli_waris');
            $table->foreignId('jenis_dokumen_id')->constrained('jenis_dokumen');
            $table->string('nama_file', 255);
            $table->string('path', 500);
            $table->string('mime_type', 100);
            $table->integer('ukuran');
            $table->timestamps();

            $table->index('pengajuan_ahli_waris_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_pengajuan');
    }
};
