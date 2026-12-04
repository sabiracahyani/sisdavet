<?php

namespace App\Models;

use App\Enums\KodeStatusCavet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusCavet extends Model
{
    protected $table = 'status_cavet';

    protected $fillable = ['kode', 'nama'];

    protected function casts(): array
    {
        return ['kode' => KodeStatusCavet::class];
    }

    public function cavet(): HasMany
    {
        return $this->hasMany(Cavet::class, 'status_cavet_id');
    }
}
