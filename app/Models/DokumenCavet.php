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

    public function cavet(): BelongsTo
    {
        return $this->belongsTo(Cavet::class, 'cavet_id');
    }

    public function jenisDokumen(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class, 'jenis_dokumen_id');
    }
}
