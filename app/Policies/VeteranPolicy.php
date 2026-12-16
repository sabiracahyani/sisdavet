<?php

namespace App\Policies;

use App\Enums\KodePeran;
use App\Models\Pengguna;
use App\Models\Veteran;

/**
 * Data veteran hanya bisa dilihat (BR-20). Cakupan mengikuti satuan pendaftar cavet asal (BR-08).
 * Sengaja tidak ada aturan update atau delete. Satu pengecualian: KEP dicatat Admin Pusat (FR-026).
 */
class VeteranPolicy
{
    public function view(Pengguna $pengguna, Veteran $veteran): bool
    {
        $ids = $pengguna->satuanTerjangkauIds();

        return $ids === null || in_array($veteran->cavet->satuan_id, $ids, true);
    }

    // Pencatatan dan koreksi KEP Menhan hanya Admin Pusat (FR-026, BR-20).
    public function catatKep(Pengguna $pengguna): bool
    {
        return $pengguna->punyaPeran(KodePeran::PUSAT);
    }
}
