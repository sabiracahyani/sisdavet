<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenCavet extends Model
{
    protected $table = 'dokumen_cavet';

    protected $fillable = ['cavet_id', 'jenis_dokumen_id', 'nama_file', 'path', 'mime_type', 'ukuran'];

    protected function casts(): array
    {
        return ['ukuran' => 'integer'];
    }

    // Ukuran untuk tampilan, misalnya "820 KB" atau "1,4 MB".
    public function ukuranTampil(): string
    {
        $kb = $this->ukuran / 1024;

        return $kb < 1024
            ? number_format(max(1, round($kb)), 0, ',', '.').' KB'
            : number_format($kb / 1024, 1, ',', '.').' MB';
    }

    public function cavet(): BelongsTo
    {
        return $this->belongsTo(Cavet::class, 'cavet_id');
    }

    public function jenisDokumen(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class, 'jenis_dokumen_id');
    }
}
