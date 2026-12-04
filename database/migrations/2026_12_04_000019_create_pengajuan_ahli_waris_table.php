<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_ahli_waris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('veteran_id')->constrained('veteran');
            $table->foreignId('status_pengajuan_id')->constrained('status_pengajuan');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['veteran_id', 'status_pengajuan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_ahli_waris');
    }
};
