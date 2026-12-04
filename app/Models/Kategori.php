<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    protected $table = 'kategori';

    protected $fillable = ['kode', 'awalan_npv', 'nama'];

    public function cavet(): HasMany
    {
        return $this->hasMany(Cavet::class, 'kategori_id');
    }
}
