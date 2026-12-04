<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('golongan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_veteran_id')->constrained('jenis_veteran');
            $table->string('kode', 20);
            $table->string('nama', 100);
            $table->timestamps();

            // Satu golongan hanya berlaku pada satu jenis veteran (BR-27).
            $table->unique(['jenis_veteran_id', 'kode']);
            $table->index('jenis_veteran_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('golongan');
    }
};
