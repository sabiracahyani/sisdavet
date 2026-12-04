<?php

namespace App\Models;

use App\Enums\KodePeran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Peran extends Model
{
    protected $table = 'peran';

    protected $fillable = ['kode', 'nama'];

    protected function casts(): array
    {
        return ['kode' => KodePeran::class];
    }

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'peran_id');
    }
}
