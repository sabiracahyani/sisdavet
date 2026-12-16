<?php

namespace App\Http\Controllers;

use App\Enums\KodePeran;
use App\Enums\KodeStatusCavet;
use App\Enums\PeruntukanDokumen;
use App\Http\Requests\KeputusanVerifikasiRequest;
use App\Models\Cavet;
use App\Models\JenisDokumen;
use App\Policies\CavetPolicy;
use App\Services\CavetService;
use App\Support\AntreanCavet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Verifikasi berkas cavet TP-II dan TP-I (UC-05, UC-12).
class VerifikasiCavetController extends Controller
{
    public function __construct(private CavetService $layanan) {}

    public function index(Request $request): View
    {
        // Antrean urut dari yang paling lama menunggu.
        return view('verifikasi.index', [
            'cavet' => AntreanCavet::untuk($request, CavetPolicy::statusAntrean($request->user()->kodePeran())),
            'cari' => trim((string) $request->query('cari', '')),
        ]);
    }

    public function show(Request $request, Cavet $cavet): View
    {
        Gate::authorize('verifikasi', $cavet);

        $cavet->load(['satuan:id,nama', 'kategori', 'provinsi', 'usulGolongan.jenisVeteran', 'status', 'riwayatTerakhir', 'dokumen.jenisDokumen']);
        $pengguna = $request->user();
        $status = $cavet->status->kode;

        return view('verifikasi.show', [
            'cavet' => $cavet,
            'tingkat' => $pengguna->kodePeran(),
            'kekurangan' => $status === KodeStatusCavet::DRAFT
                ? $this->layanan->kekurangan($cavet)
                : [],
            'jenisDokumen' => JenisDokumen::where('peruntukan', PeruntukanDokumen::CAVET)->orderBy('id')->get(),
        ]);
    }

    public function teruskan(KeputusanVerifikasiRequest $request, Cavet $cavet): RedirectResponse
    {
        Gate::authorize('verifikasi', $cavet);
        $pengguna = $request->user();

        if ($pengguna->punyaPeran(KodePeran::TP1)) {
            $this->layanan->teruskanTp1($cavet, $pengguna, $request->ttdAtasan(), $request->file('berkas_fv7'));
            $pesan = "Cavet {$cavet->nama} berhasil diteruskan ke Pusat.";
        } else {
            $this->layanan->teruskanTp2($cavet, $pengguna, $request->ttdAtasan());
            $pesan = "Cavet {$cavet->nama} berhasil diteruskan ke TP-I.";
        }

        return redirect()->route('verifikasi.index')->with('berhasil', $pesan);
    }

    public function tolak(KeputusanVerifikasiRequest $request, Cavet $cavet): RedirectResponse
    {
        Gate::authorize('verifikasi', $cavet);

        $this->layanan->tolak($cavet, $request->user(), $request->ttdAtasan(), $request->validated('catatan'));

        return redirect()->route('verifikasi.index')->with('berhasil', "Berkas {$cavet->nama} ditolak. TP-II dapat mengajukannya kembali sebagai cavet baru.");
    }
}
