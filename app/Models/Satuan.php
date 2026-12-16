<?php

namespace App\Models;

use App\Enums\TingkatSatuan;
use App\Models\Concerns\DibatasiSatuan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satuan extends Model
{
    use DibatasiSatuan;

    protected $table = 'satuan';

    // Cakupan satuan memakai id satuan itu sendiri.
    protected function kolomSatuanCakupan(): string
    {
        return 'id';
    }

    protected $fillable = ['induk_id', 'provinsi_id', 'tingkat', 'nama', 'kode_pendaftaran', 'nomor_urut_pendaftaran'];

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
