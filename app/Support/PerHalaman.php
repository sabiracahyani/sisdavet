<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Jumlah baris per halaman dari parameter ?per_halaman. Hanya pilihan di config sisdavet.per_halaman
 * (15, 30, 50) yang diterima; nilai lain memakai pilihan pertama. Dipakai semua daftar.
 */
class PerHalaman
{
    public static function dari(Request $request): int
    {
        $pilihan = config('sisdavet.per_halaman');
        $diminta = (int) $request->query('per_halaman');

        return in_array($diminta, $pilihan, true) ? $diminta : $pilihan[0];
    }
}
