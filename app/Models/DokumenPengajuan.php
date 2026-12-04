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

    // Ukuran berkas untuk tampilan, contoh "820 KB" atau "1,4 MB".
    public function ukuranTampil(): string
    {
        $kb = $this->ukuran / 1024;

        return $kb < 1024
            ? number_format(max(1, round($kb)), 0, ',', '.').' KB'
            : number_format($kb / 1024, 1, ',', '.').' MB';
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
