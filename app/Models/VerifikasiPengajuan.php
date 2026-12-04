<?php

namespace App\Models;

use App\Enums\TingkatVerifikasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerifikasiPengajuan extends Model
{
    protected $table = 'verifikasi_pengajuan';

    protected $fillable = ['pengajuan_ahli_waris_id', 'pengguna_id', 'tingkat', 'ttd_atasan'];

    protected function casts(): array
    {
        return [
            'tingkat' => TingkatVerifikasi::class,
            'ttd_atasan' => 'boolean',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanAhliWaris::class, 'pengajuan_ahli_waris_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
