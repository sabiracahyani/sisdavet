<?php

namespace App\Models;

use App\Enums\KodeStatusPengajuan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusPengajuan extends Model
{
    protected $table = 'status_pengajuan';

    protected $fillable = ['kode', 'nama'];

    protected function casts(): array
    {
        return ['kode' => KodeStatusPengajuan::class];
    }

    /**
     * Id baris status menurut kodenya. Id tetap (diisi di migration), jadi aman disimpan per permintaan.
     */
    public static function idDari(KodeStatusPengajuan $kode): int
    {
        static $peta = null;
        $peta ??= static::pluck('id', 'kode')->all();

        return $peta[$kode->value];
    }

    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanAhliWaris::class, 'status_pengajuan_id');
    }
}
