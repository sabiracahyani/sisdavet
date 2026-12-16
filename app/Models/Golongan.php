<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Golongan extends Model
{
    protected $table = 'golongan';

    protected $fillable = ['jenis_veteran_id', 'kode', 'nama'];

    public function jenisVeteran(): BelongsTo
    {
        return $this->belongsTo(JenisVeteran::class, 'jenis_veteran_id');
    }

    public function veteran(): HasMany
    {
        return $this->hasMany(Veteran::class, 'golongan_id');
    }

    // Cavet dengan golongan hasil hitungan ini (FR-024).
    public function cavet(): HasMany
    {
        return $this->hasMany(Cavet::class, 'golongan_id');
    }
}
