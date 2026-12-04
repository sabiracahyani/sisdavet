<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nomor urut terakhir per awalan (A-04). Baris dikunci saat penetapan MS.
        // TODO validasi: Q-17
        Schema::create('urutan_npv', function (Blueprint $table) {
            $table->id();
            $table->char('awalan', 2)->unique();
            $table->integer('nomor_terakhir')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('urutan_npv');
    }
};
