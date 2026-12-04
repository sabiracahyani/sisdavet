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

    // Cavet yang mengusulkan golongan ini.
    public function cavetPengusul(): HasMany
    {
        return $this->hasMany(Cavet::class, 'usul_golongan_id');
    }
}
