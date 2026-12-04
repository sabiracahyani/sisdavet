<?php

namespace App\Models;

use App\Enums\PeruntukanDokumen;
use Illuminate\Database\Eloquent\Model;

class JenisDokumen extends Model
{
    protected $table = 'jenis_dokumen';

    // Berita acara litring TP-I. Diunggah TP-I saat verifikasi, bukan oleh TP-II. TODO validasi: Q-14
    public const NAMA_FV7 = 'FV-7';

    protected $fillable = ['nama', 'peruntukan', 'wajib'];

    protected function casts(): array
    {
        return [
            'peruntukan' => PeruntukanDokumen::class,
            'wajib' => 'boolean',
        ];
    }
}
