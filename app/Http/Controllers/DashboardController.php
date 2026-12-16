<?php

namespace App\Http\Controllers;

use App\Models\Satuan;
use App\Services\DashboardService;
use App\Support\PetaProvinsi;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Dashboard sesuai peran (FR-001) dengan statistik dan sebaran provinsi (FR-016).
class DashboardController extends Controller
{
    /** Pilihan filter hidup atau meninggal. Kunci dipakai di URL, nilai dipakai di query. */
    private const FILTER = ['semua' => null, 'hidup' => true, 'meninggal' => false];

    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        $pengguna = $request->user();

        $filter = array_key_exists((string) $request->query('status'), self::FILTER)
            ? (string) $request->query('status')
            : 'semua';

        // Filter tahun KEP (FR-016). Hanya tahun yang ada datanya dalam cakupan yang diterima, selain itu semua tahun.
        $pilihanTahun = $dashboard->pilihanTahun($pengguna);
        $tahun = in_array((int) $request->query('tahun'), $pilihanTahun, true) ? (int) $request->query('tahun') : null;

        $data = $dashboard->untuk($pengguna, self::FILTER[$filter], $tahun);

        // Provinsi yang diklik pada peta atau tabel. Id yang tidak dikenal diabaikan.
        $terpilih = $data['provinsi']->firstWhere('id', (int) $request->query('provinsi'));

        // Satuan dalam cakupan pengguna. Null untuk Admin Pusat (semua satuan).
        $satuanCakupan = $pengguna->satuanTerjangkauIds() === null
            ? null
            : Satuan::dalamCakupan($pengguna)->orderBy('nama')->get(['id', 'nama']);

        return view('dashboard', $data + [
            'pengguna' => $pengguna,
            'satuanCakupan' => $satuanCakupan,
            'filter' => $filter,
            'tahun' => $tahun,
            'pilihanTahun' => $pilihanTahun,
            'terpilih' => $terpilih,
            'petaViewBox' => PetaProvinsi::data()['viewBox'],
            'legenda' => PetaProvinsi::legenda($data['ambang']),
        ]);
    }
}
