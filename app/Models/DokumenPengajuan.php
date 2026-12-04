<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenPengajuan extends Model
{
    protected $table = 'dokumen_pengajuan';

    protected $fillable = [
        'pengajuan_ahli_waris_id', 'jenis_dokumen_id', 'nama_file', 'path', 'mime_type', 'ukuran',
    ];

    protected function casts(): array
    {
        return ['ukuran' => 'integer'];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanAhliWaris::class, 'pengajuan_ahli_waris_id');
    }

    public function jenisDokumen(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class, 'jenis_dokumen_id');
    }
}
