<?php

namespace App\Http\Controllers;

use App\Enums\KodeStatusCavet;
use App\Enums\PeruntukanDokumen;
use App\Http\Requests\TetapkanHasilRequest;
use App\Models\Cavet;
use App\Models\Golongan;
use App\Models\JenisDokumen;
use App\Support\AntreanCavet;
use App\Services\PenetapanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Pencatatan hasil sidang penetapan oleh Admin Pusat (UC-08, FR-013, FR-014).
class PenetapanController extends Controller
{
    public function index(Request $request): View
    {
        return view('penetapan.index', [
            'cavet' => AntreanCavet::untuk($request, [KodeStatusCavet::MENUNGGU_PENETAPAN]),
            'cari' => trim((string) $request->query('cari', '')),
        ]);
    }

    public function show(Cavet $cavet): View
    {
        Gate::authorize('tetapkan', $cavet);

        $cavet->load(['satuan:id,nama', 'kategori', 'provinsi', 'usulGolongan.jenisVeteran', 'status', 'dokumen.jenisDokumen']);

        return view('penetapan.show', [
            'cavet' => $cavet,
            'jenisDokumen' => JenisDokumen::where('peruntukan', PeruntukanDokumen::CAVET)->orderBy('id')->get(),
            'golonganPerJenis' => Golongan::with('jenisVeteran')->orderBy('jenis_veteran_id')->orderBy('kode')->get()
                ->groupBy(fn (Golongan $g) => $g->jenisVeteran->kode),
        ]);
    }

    public function store(TetapkanHasilRequest $request, Cavet $cavet, PenetapanService $layanan): RedirectResponse
    {
        Gate::authorize('tetapkan', $cavet);

        $veteran = $layanan->tetapkan($cavet, $request->user(), $request->validated());

        $pesan = $veteran
            ? "Cavet {$cavet->nama} ditetapkan Memenuhi syarat. NPV {$veteran->npv_tampil} terbit."
            : "Cavet {$cavet->nama} ditetapkan Tidak memenuhi syarat.";

        return redirect()->route('penetapan.index')->with('berhasil', $pesan);
    }
}
