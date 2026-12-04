<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisVeteran extends Model
{
    protected $table = 'jenis_veteran';

    protected $fillable = ['kode', 'nama'];

    public function golongan(): HasMany
    {
        return $this->hasMany(Golongan::class, 'jenis_veteran_id');
    }
}
