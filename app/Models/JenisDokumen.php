<?php

namespace App\Models;

use App\Enums\PeruntukanDokumen;
use Illuminate\Database\Eloquent\Model;

class JenisDokumen extends Model
{
    protected $table = 'jenis_dokumen';

    // Berita acara litring TP-I. Diunggah TP-I saat verifikasi, bukan oleh TP-II. TODO validasi: Q-14
    public const NAMA_FV7 = 'FV-7';

    // Wajib hanya bila NIK tidak cocok dengan tanggal lahir (FR-027).
    public const NAMA_DUKCAPIL = 'Surat keterangan Dukcapil';

    protected $fillable = ['nama', 'peruntukan', 'wajib'];

    protected function casts(): array
    {
        return [
            'peruntukan' => PeruntukanDokumen::class,
            'wajib' => 'boolean',
        ];
    }

    /**
     * Jenis dokumen yang ditampilkan untuk satu cavet: bagian A dan B, ditambah bagian C bila Anumerta (FR-025).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function untukCavet(Cavet $cavet)
    {
        $peruntukan = $cavet->anumerta()
            ? [PeruntukanDokumen::CAVET, PeruntukanDokumen::CAVET_ANUMERTA]
            : [PeruntukanDokumen::CAVET];

        return self::whereIn('peruntukan', $peruntukan)->orderBy('id')->get();
    }
}
