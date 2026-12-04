<?php

namespace App\Models;

use App\Enums\HasilPenetapan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenetapanCavet extends Model
{
    protected $table = 'penetapan_cavet';

    protected $fillable = [
        'cavet_id', 'pengguna_id', 'hasil', 'tanggal_sidang', 'nomor_berita_acara', 'alasan_tms',
    ];

    // Alasan TMS tidak ikut serialisasi bawaan. Pembacaan dibatasi Policy di sprint berikutnya (BR-06).
    protected $hidden = ['alasan_tms'];

    protected function casts(): array
    {
        return [
            'hasil' => HasilPenetapan::class,
            'tanggal_sidang' => 'date',
        ];
    }

    public function cavet(): BelongsTo
    {
        return $this->belongsTo(Cavet::class, 'cavet_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
