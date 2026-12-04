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

    public function pengajuan(): HasMany
    {
        return $this->hasMany(PengajuanAhliWaris::class, 'status_pengajuan_id');
    }
}
