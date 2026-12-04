<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\Veteran;

/**
 * Data veteran hanya bisa dilihat (BR-20). Cakupan mengikuti satuan pendaftar cavet asal (BR-08).
 * Sengaja tidak ada aturan update atau delete.
 */
class VeteranPolicy
{
    public function view(Pengguna $pengguna, Veteran $veteran): bool
    {
        $ids = $pengguna->satuanTerjangkauIds();

        return $ids === null || in_array($veteran->cavet->satuan_id, $ids, true);
    }
}
