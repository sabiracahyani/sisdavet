<?php

namespace App\Models;

use App\Enums\PeruntukanDokumen;
use Illuminate\Database\Eloquent\Model;

class JenisDokumen extends Model
{
    protected $table = 'jenis_dokumen';

    protected $fillable = ['nama', 'peruntukan', 'wajib'];

    protected function casts(): array
    {
        return [
            'peruntukan' => PeruntukanDokumen::class,
            'wajib' => 'boolean',
        ];
    }
}
