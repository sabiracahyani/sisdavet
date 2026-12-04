<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusCavet extends Model
{
    protected $table = 'riwayat_status_cavet';

    // Tabel riwayat hanya punya created_at.
    const UPDATED_AT = null;

    protected $fillable = [
        'cavet_id', 'status_asal_id', 'status_tujuan_id', 'pengguna_id', 'catatan', 'batas_perbaikan',
    ];

    protected function casts(): array
    {
        return ['batas_perbaikan' => 'date'];
    }

    public function cavet(): BelongsTo
    {
        return $this->belongsTo(Cavet::class, 'cavet_id');
    }

    public function statusAsal(): BelongsTo
    {
        return $this->belongsTo(StatusCavet::class, 'status_asal_id');
    }

    public function statusTujuan(): BelongsTo
    {
        return $this->belongsTo(StatusCavet::class, 'status_tujuan_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
