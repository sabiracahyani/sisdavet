<?php

use App\Support\NomorPendaftaran;
use Carbon\Carbon;
use Database\Seeders\JenisDokumenSeeder;
use Database\Seeders\JenisVeteranSeeder;
use Database\Seeders\KategoriSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Revisi hasil wawancara Pusvet kedua dan Permenhan 10/2016 (PRD 1.3, ERD v3.4).
 *
 * Skema: kode tempat dan penghitung nomor pendaftaran di satuan; nomor pendaftaran, masa bakti, dan
 * tanggal meninggal (Anumerta) di cavet; usul_golongan_id menjadi golongan_id (diisi sistem); kolom
 * predikat dihapus karena predikat adalah jenis veteran; KEP di veteran; tabel ahli_waris_cavet.
 *
 * Basis data yang sudah berisi data juga dirapikan: data master diperbarui lewat seeder master yang
 * idempoten, dan cavet lama diberi tanggal serta nomor pendaftaran. Pada instalasi baru tabelnya masih
 * kosong, jadi bagian data dilewati dan seeder biasa yang mengisinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('satuan', function (Blueprint $table) {
            $table->string('kode_pendaftaran', 20)->nullable();
            // Nomor urut pendaftaran terakhir. Dikunci saat cavet baru disimpan (FR-023).
            $table->unsignedInteger('nomor_urut_pendaftaran')->default(0);
        });

        // Golongan kini dihitung sistem dari predikat dan masa bakti (FR-024).
        Schema::table('cavet', function (Blueprint $table) {
            $table->renameColumn('usul_golongan_id', 'golongan_id');
        });
        DB::statement('ALTER INDEX cavet_usul_golongan_id_index RENAME TO cavet_golongan_id_index');
        DB::statement('ALTER TABLE cavet RENAME CONSTRAINT cavet_usul_golongan_id_foreign TO cavet_golongan_id_foreign');

        Schema::table('cavet', function (Blueprint $table) {
            $table->dropColumn('predikat');
            // Boleh kosong di basis data agar baris lama tetap sah. Cavet baru selalu mengisinya.
            $table->string('nomor_pendaftaran', 60)->nullable()->unique();
            $table->unsignedInteger('nomor_urut_pendaftaran')->nullable();
            $table->date('tanggal_pendaftaran')->nullable();
            $table->unsignedSmallInteger('masa_bakti_tahun')->nullable();
            $table->unsignedSmallInteger('masa_bakti_bulan')->nullable();
            // Hanya Cavet Anumerta (FR-025).
            $table->date('tanggal_meninggal')->nullable();

            $table->unique(['satuan_id', 'nomor_urut_pendaftaran']);
        });

        Schema::table('veteran', function (Blueprint $table) {
            $table->string('nomor_kep', 60)->nullable();
            $table->date('tanggal_kep')->nullable();
            $table->unsignedInteger('nomor_urut_kep')->nullable();

            // Satu KEP memuat banyak veteran, tetapi nomor urut dalam satu KEP tidak boleh ganda (FR-026).
            $table->unique(['nomor_kep', 'nomor_urut_kep']);
            // Filter tahun dashboard memakai tanggal KEP.
            $table->index('tanggal_kep');
        });

        Schema::create('ahli_waris_cavet', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cavet_id')->constrained('cavet');
            $table->foreignId('ahli_waris_id')->constrained('ahli_waris');
            $table->foreignId('hubungan_keluarga_id')->constrained('hubungan_keluarga');
            $table->timestamps();

            $table->unique(['cavet_id', 'ahli_waris_id']);
            $table->index('cavet_id');
        });

        if (DB::table('jenis_veteran')->exists()) {
            $this->perbaruiDataMaster();
        }
        if (DB::table('cavet')->exists()) {
            $this->isiCavetLama();
        }
    }

    private function perbaruiDataMaster(): void
    {
        // Golongan tunggal Perdamaian menjadi golongan A (Pasal 4 ayat (3)). Id tetap, jadi data veteran tidak berubah.
        $perdamaian = DB::table('jenis_veteran')->where('kode', 'PERDAMAIAN')->value('id');
        DB::table('golongan')->where('jenis_veteran_id', $perdamaian)->where('kode', 'TUNGGAL')
            ->update(['kode' => 'A', 'nama' => 'Golongan A', 'updated_at' => now()]);

        // Nama baru dokumen ahli waris. Berkas yang sudah diunggah tetap tertaut.
        DB::table('jenis_dokumen')->where('peruntukan', 'AHLI_WARIS')->where('nama', 'KEP veteran')
            ->update(['nama' => 'KEP atau piagam veteran', 'updated_at' => now()]);

        // "Dokumen Tundayatu" dihapus dari persyaratan (Tundayatu adalah tunjangan, bukan dokumen).
        // Unggahan data uji untuk jenis ini ikut dihapus.
        $tundayatu = DB::table('jenis_dokumen')->where('nama', 'Dokumen Tundayatu')->value('id');
        if ($tundayatu) {
            $berkas = DB::table('dokumen_pengajuan')->where('jenis_dokumen_id', $tundayatu)->pluck('path')->all();
            DB::table('dokumen_pengajuan')->where('jenis_dokumen_id', $tundayatu)->delete();
            DB::table('jenis_dokumen')->where('id', $tundayatu)->delete();
            $this->hapusBerkas($berkas);
        }

        // Seeder master bersifat idempoten (updateOrCreate), jadi aman dijalankan di atas data yang ada.
        (new JenisVeteranSeeder)->run();
        (new KategoriSeeder)->run();
        (new JenisDokumenSeeder)->run();
    }

    /**
     * Cavet lama: tanggal pendaftaran dari tanggal dibuat, nomor urut menurut urutan id per satuan,
     * dan golongan dari golongan veteran bila usul golongan kosong. Masa bakti tetap kosong.
     */
    private function isiCavetLama(): void
    {
        DB::statement(<<<'SQL'
            UPDATE cavet SET golongan_id = veteran.golongan_id
            FROM veteran WHERE veteran.cavet_id = cavet.id AND cavet.golongan_id IS NULL
        SQL);

        $satuan = DB::table('satuan')->whereIn('id', DB::table('cavet')->select('satuan_id'))->get(['id', 'nama', 'kode_pendaftaran']);

        foreach ($satuan as $s) {
            // Satuan lama semuanya data contoh. Kode tempatnya diturunkan dari nama, sama seperti DemoSeeder.
            $kodeTempat = $s->kode_pendaftaran ?: self::kodeDariNama($s->nama);
            $urut = 0;

            $daftar = DB::table('cavet')
                ->join('kategori', 'kategori.id', '=', 'cavet.kategori_id')
                ->join('provinsi', 'provinsi.id', '=', 'cavet.provinsi_id')
                ->where('cavet.satuan_id', $s->id)
                ->orderBy('cavet.id')
                ->get(['cavet.id', 'cavet.created_at', 'kategori.awalan_npv', 'provinsi.kode_npv']);

            foreach ($daftar as $c) {
                $urut++;
                $tanggal = Carbon::parse($c->created_at)->startOfDay();

                DB::table('cavet')->where('id', $c->id)->update([
                    'tanggal_pendaftaran' => $tanggal->toDateString(),
                    'nomor_urut_pendaftaran' => $urut,
                    'nomor_pendaftaran' => NomorPendaftaran::susun($c->awalan_npv ?? $c->kode_npv, $kodeTempat, $urut, $tanggal),
                ]);
            }

            DB::table('satuan')->where('id', $s->id)->update([
                'kode_pendaftaran' => $kodeTempat,
                'nomor_urut_pendaftaran' => $urut,
            ]);
        }
    }

    /** "TP-II Bandung (contoh)" menjadi "BANDUNG". Hanya untuk satuan contoh yang belum punya kode. */
    public static function kodeDariNama(string $nama): string
    {
        $inti = trim(preg_replace(['/\(contoh\)/i', '/^TP-I{1,2}\s+/i'], '', $nama));

        return mb_substr(strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $inti)), 0, 20);
    }

    private function hapusBerkas(array $berkas): void
    {
        // Gagal menghapus berkas tidak menggagalkan migration: berkas yatim tidak merusak data.
        foreach ($berkas as $path) {
            try {
                Storage::disk(config('sisdavet.disk_dokumen'))->delete($path);
            } catch (Throwable) {
                // Abaikan.
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahli_waris_cavet');

        Schema::table('veteran', function (Blueprint $table) {
            $table->dropUnique(['nomor_kep', 'nomor_urut_kep']);
            $table->dropIndex(['tanggal_kep']);
            $table->dropColumn(['nomor_kep', 'tanggal_kep', 'nomor_urut_kep']);
        });

        Schema::table('cavet', function (Blueprint $table) {
            $table->dropUnique(['satuan_id', 'nomor_urut_pendaftaran']);
            $table->dropColumn(['nomor_pendaftaran', 'nomor_urut_pendaftaran', 'tanggal_pendaftaran',
                'masa_bakti_tahun', 'masa_bakti_bulan', 'tanggal_meninggal']);
            $table->string('predikat', 100)->nullable();
        });
        DB::statement('ALTER TABLE cavet RENAME CONSTRAINT cavet_golongan_id_foreign TO cavet_usul_golongan_id_foreign');
        DB::statement('ALTER INDEX cavet_golongan_id_index RENAME TO cavet_usul_golongan_id_index');
        Schema::table('cavet', fn (Blueprint $table) => $table->renameColumn('golongan_id', 'usul_golongan_id'));

        Schema::table('satuan', fn (Blueprint $table) => $table->dropColumn(['kode_pendaftaran', 'nomor_urut_pendaftaran']));
    }
};
