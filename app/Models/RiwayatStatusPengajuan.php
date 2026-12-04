<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusPengajuan extends Model
{
    protected $table = 'riwayat_status_pengajuan';

    // Tabel riwayat hanya punya created_at.
    const UPDATED_AT = null;

    protected $fillable = [
        'pengajuan_ahli_waris_id', 'status_asal_id', 'status_tujuan_id', 'pengguna_id', 'catatan', 'batas_perbaikan',
    ];

    protected function casts(): array
    {
        return ['batas_perbaikan' => 'date'];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanAhliWaris::class, 'pengajuan_ahli_waris_id');
    }

    public function statusAsal(): BelongsTo
    {
        return $this->belongsTo(StatusPengajuan::class, 'status_asal_id');
    }

    public function statusTujuan(): BelongsTo
    {
        return $this->belongsTo(StatusPengajuan::class, 'status_tujuan_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
