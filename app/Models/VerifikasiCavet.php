<?php

namespace App\Models;

use App\Enums\TingkatVerifikasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerifikasiCavet extends Model
{
    protected $table = 'verifikasi_cavet';

    protected $fillable = ['cavet_id', 'pengguna_id', 'tingkat'];

    protected function casts(): array
    {
        return [
            'tingkat' => TingkatVerifikasi::class,
        ];
    }

    public function cavet(): BelongsTo
    {
        return $this->belongsTo(Cavet::class, 'cavet_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
