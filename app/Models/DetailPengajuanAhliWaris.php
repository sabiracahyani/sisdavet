<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPengajuanAhliWaris extends Model
{
    protected $table = 'detail_pengajuan_ahli_waris';

    protected $fillable = ['pengajuan_ahli_waris_id', 'ahli_waris_id', 'hubungan_keluarga_id'];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanAhliWaris::class, 'pengajuan_ahli_waris_id');
    }

    public function ahliWaris(): BelongsTo
    {
        return $this->belongsTo(AhliWaris::class, 'ahli_waris_id');
    }

    public function hubunganKeluarga(): BelongsTo
    {
        return $this->belongsTo(HubunganKeluarga::class, 'hubungan_keluarga_id');
    }
}
