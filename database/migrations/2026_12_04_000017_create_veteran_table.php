<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('veteran', function (Blueprint $table) {
            $table->id();
            // Data diri tetap di cavet. Veteran tidak menyalin data diri.
            $table->foreignId('cavet_id')->unique()->constrained('cavet');
            // Jenis veteran diturunkan lewat golongan.jenis_veteran_id.
            $table->foreignId('golongan_id')->constrained('golongan');
            // Disimpan tanpa titik, contoh 21211341. Tampilan XX.XXX.XXX lewat accessor.
            $table->string('npv', 20)->unique();
            $table->boolean('hidup')->default(true);
            $table->date('tanggal_meninggal')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('veteran');
    }
};
