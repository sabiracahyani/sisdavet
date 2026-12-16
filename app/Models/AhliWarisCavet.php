<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ahli waris Cavet Anumerta (FR-025). Bentuknya sama dengan detail pengajuan ahli waris. */
class AhliWarisCavet extends Model
{
    protected $table = 'ahli_waris_cavet';

    protected $fillable = ['cavet_id', 'ahli_waris_id', 'hubungan_keluarga_id'];

    public function cavet(): BelongsTo
    {
        return $this->belongsTo(Cavet::class, 'cavet_id');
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
