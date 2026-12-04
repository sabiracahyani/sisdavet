<?php

namespace App\Http\Controllers;

use App\Models\Satuan;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Dashboard sesuai peran (FR-001). Statistik dan sebaran provinsi menyusul di Sprint 5 (FR-016).
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $pengguna = $request->user();

        // Satuan dalam cakupan pengguna. Null untuk Admin Pusat (semua satuan).
        $satuanCakupan = $pengguna->satuanTerjangkauIds() === null
            ? null
            : Satuan::dalamCakupan($pengguna)->orderBy('nama')->get(['id', 'nama']);

        return view('dashboard', [
            'pengguna' => $pengguna,
            'satuanCakupan' => $satuanCakupan,
        ]);
    }
}
