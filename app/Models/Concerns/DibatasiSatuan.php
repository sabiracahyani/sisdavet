<?php

namespace App\Models\Concerns;

use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pembatasan data menurut hierarki satuan (BR-08, FR-002).
 * TP-II hanya satuannya, TP-I hanya TP-II di bawahnya, Pusat semua.
 * Dipakai di semua daftar dan detail: Model::dalamCakupan($pengguna).
 */
trait DibatasiSatuan
{
    public function scopeDalamCakupan(Builder $query, Pengguna $pengguna): Builder
    {
        $idSatuan = $pengguna->satuanTerjangkauIds();

        // Null berarti Admin Pusat, tanpa batas.
        if ($idSatuan === null) {
            return $query;
        }

        return $query->whereIn($this->qualifyColumn($this->kolomSatuanCakupan()), $idSatuan);
    }

    /** Kolom yang menyimpan satuan pemilik data. */
    protected function kolomSatuanCakupan(): string
    {
        return 'satuan_id';
    }
}
