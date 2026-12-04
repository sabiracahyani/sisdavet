<?php

namespace App\Models;

use App\Enums\TingkatSatuan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satuan extends Model
{
    protected $table = 'satuan';

    protected $fillable = ['induk_id', 'provinsi_id', 'tingkat', 'nama'];

    protected function casts(): array
    {
        return ['tingkat' => TingkatSatuan::class];
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'induk_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(Satuan::class, 'induk_id');
    }

    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class, 'provinsi_id');
    }

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'satuan_id');
    }

    public function cavet(): HasMany
    {
        return $this->hasMany(Cavet::class, 'satuan_id');
    }
}
