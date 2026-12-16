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
        Schema::create('cavet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('satuan_id')->constrained('satuan');
            $table->foreignId('kategori_id')->constrained('kategori');
            // Provinsi domisili. Dipakai untuk awalan NPV kategori Umum.
            $table->foreignId('provinsi_id')->constrained('provinsi');
            // Boleh kosong di database, wajib saat Teruskan (divalidasi di aplikasi).
            $table->foreignId('usul_golongan_id')->nullable()->constrained('golongan');
            $table->foreignId('status_cavet_id')->constrained('status_cavet');
            // Tidak unik. NIK yang pernah TMS boleh mendaftar lagi (A-01).
            $table->char('nik', 16);
            $table->string('nama', 150);
            $table->string('tempat_lahir', 100);
            $table->date('tanggal_lahir');
            // Nilai App\Enums\JenisKelamin: L, P.
            $table->string('jenis_kelamin', 1);
            $table->text('alamat');
            // Isian FV-1, semuanya boleh kosong.
            $table->string('nrp_nip', 30)->nullable();
            $table->string('pekerjaan', 100)->nullable();
            // Nilai App\Enums\StatusPendaftar: PENSIUNAN, VETERAN_MURNI.
            $table->string('status_pendaftar', 20)->nullable();
            // Arti isian predikat [Perlu Validasi Pusvet] (Q-13).
            $table->string('predikat', 100)->nullable();
            $table->text('riwayat_perjuangan')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['satuan_id', 'status_cavet_id']);
            $table->index('provinsi_id');
            $table->index('nik');
            $table->index('usul_golongan_id');
        });

        // Indeks unik parsial: satu NIK hanya boleh punya satu pendaftaran aktif.
        // Aktif berarti belum dihapus dan statusnya bukan status yang membolehkan daftar ulang.
        // MS tetap terkunci sehingga NIK yang sudah MS tidak bisa mendaftar lagi (BR-09).
        // Q-02 diputuskan Pusvet (Desember 2026): TMS dan DITOLAK boleh didaftarkan ulang.
        $kodeBebas = array_map(fn ($s) => $s->value, KodeStatusCavet::bolehDaftarUlang());
        $idBebas = DB::table('status_cavet')->whereIn('kode', $kodeBebas)->pluck('id')->implode(', ');

        DB::statement(
            "CREATE UNIQUE INDEX cavet_nik_aktif_unique ON cavet (nik) "
            ."WHERE deleted_at IS NULL AND status_cavet_id NOT IN ({$idBebas})"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('cavet');
    }
};
