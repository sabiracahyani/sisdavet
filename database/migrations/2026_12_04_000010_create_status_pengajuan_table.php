<?php

use App\Enums\KodeStatusPengajuan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 60);
            $table->timestamps();
        });

        // Diisi di migration agar sama perlakuannya dengan status_cavet.
        $sekarang = now();
        foreach (KodeStatusPengajuan::cases() as $status) {
            DB::table('status_pengajuan')->insert([
                'kode' => $status->value,
                'nama' => $status->label(),
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('status_pengajuan');
    }
};
