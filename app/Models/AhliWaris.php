<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AhliWaris extends Model
{
    protected $table = 'ahli_waris';

    protected $fillable = ['nik', 'nama', 'tanggal_lahir', 'alamat'];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPengajuanAhliWaris::class, 'ahli_waris_id');
    }

    public function pengajuan(): BelongsToMany
    {
        return $this->belongsToMany(PengajuanAhliWaris::class, 'detail_pengajuan_ahli_waris', 'ahli_waris_id', 'pengajuan_ahli_waris_id')
            ->withPivot('hubungan_keluarga_id')
            ->withTimestamps();
    }
}
