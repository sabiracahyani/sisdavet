<?php

namespace App\Http\Controllers;

use App\Enums\KodeStatusCavet;
use App\Enums\PeruntukanDokumen;
use App\Models\Cavet;
use App\Models\JenisDokumen;
use App\Support\AntreanCavet;
use App\Services\CavetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Verifikasi akhir Admin Pusat (UC-07, FR-012). Tanpa pengembalian berkas (BR-05).
class VerifikasiAkhirController extends Controller
{
    public function index(Request $request): View
    {
        return view('verifikasi-akhir.index', [
            'cavet' => AntreanCavet::untuk($request, [KodeStatusCavet::DITERUSKAN_KE_PUSAT]),
            'cari' => trim((string) $request->query('cari', '')),
        ]);
    }

    public function show(Cavet $cavet): View
    {
        Gate::authorize('verifikasiAkhir', $cavet);

        $cavet->load(['satuan:id,nama', 'kategori', 'provinsi', 'usulGolongan.jenisVeteran', 'status', 'dokumen.jenisDokumen']);

        return view('verifikasi-akhir.show', [
            'cavet' => $cavet,
            'jenisDokumen' => JenisDokumen::where('peruntukan', PeruntukanDokumen::CAVET)->orderBy('id')->get(),
        ]);
    }

    public function selesai(Request $request, Cavet $cavet, CavetService $layanan): RedirectResponse
    {
        Gate::authorize('verifikasiAkhir', $cavet);

        $layanan->selesaikanVerifikasiAkhir($cavet, $request->user());

        return redirect()->route('verifikasi-akhir.index')
            ->with('berhasil', "Verifikasi akhir cavet {$cavet->nama} selesai. Berkas menunggu penetapan sidang.");
    }
}
