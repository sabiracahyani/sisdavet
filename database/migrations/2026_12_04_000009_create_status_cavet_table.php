<?php

use App\Enums\KodeStatusCavet;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_cavet', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 60);
            $table->timestamps();
        });

        // Baris status diisi di sini, bukan hanya di seeder, karena indeks unik parsial
        // cavet.nik (migration cavet) perlu id status TMS dan DITOLAK saat tabel dibuat.
        $sekarang = now();
        foreach (KodeStatusCavet::cases() as $status) {
            DB::table('status_cavet')->insert([
                'kode' => $status->value,
                'nama' => $status->label(),
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('status_cavet');
    }
};
