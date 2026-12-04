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

    /**
     * Id baris status menurut kodenya. Id tetap (diisi di migration), jadi aman disimpan per permintaan.
     */
    public static function idDari(KodeStatusCavet $kode): int
    {
        static $peta = null;
        $peta ??= static::pluck('id', 'kode')->all();

        return $peta[$kode->value];
    }

    public function cavet(): HasMany
    {
        return $this->hasMany(Cavet::class, 'status_cavet_id');
    }
}
