<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provinsi extends Model
{
    protected $table = 'provinsi';

    protected $fillable = ['kode_npv', 'nama'];

    public function satuan(): HasMany
    {
        return $this->hasMany(Satuan::class, 'provinsi_id');
    }

    public function cavet(): HasMany
    {
        return $this->hasMany(Cavet::class, 'provinsi_id');
    }
}
