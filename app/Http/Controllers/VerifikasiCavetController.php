<?php

namespace App\Http\Controllers;

use App\Enums\KodePeran;
use App\Enums\KodeStatusCavet;
use App\Enums\PeruntukanDokumen;
use App\Http\Requests\KeputusanVerifikasiRequest;
use App\Models\Cavet;
use App\Models\JenisDokumen;
use App\Models\StatusCavet;
use App\Policies\CavetPolicy;
use App\Services\CavetService;
use App\Support\HariKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Verifikasi berkas cavet TP-II dan TP-I (UC-05, UC-06, UC-12).
class VerifikasiCavetController extends Controller
{
    public function __construct(private CavetService $layanan) {}

    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $cari = trim((string) $request->query('cari', ''));
        $idStatus = array_map(
            fn (KodeStatusCavet $kode) => StatusCavet::idDari($kode),
            CavetPolicy::statusAntrean($pengguna->kodePeran()),
        );

        // Antrean urut dari yang paling lama menunggu.
        $cavet = Cavet::dalamCakupan($pengguna)
            ->whereIn('status_cavet_id', $idStatus)
            ->with(['satuan:id,nama', 'status', 'riwayatTerakhir'])
            ->when($cari !== '', function ($q) use ($cari) {
                $pola = addcslashes($cari, '%_\\');
                $q->where(fn ($q) => $q->where('nama', 'ilike', "%{$pola}%")->orWhere('nik', 'like', "{$pola}%"));
            })
            ->oldest('updated_at')
            ->oldest('id')
            ->paginate(config('sisdavet.per_halaman')[0])
            ->withQueryString();

        return view('verifikasi.index', ['cavet' => $cavet, 'cari' => $cari]);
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
            'kekurangan' => in_array($status, [KodeStatusCavet::DRAFT, KodeStatusCavet::DIKEMBALIKAN], true)
                ? $this->layanan->kekurangan($cavet)
                : [],
            'jenisDokumen' => JenisDokumen::where('peruntukan', PeruntukanDokumen::CAVET)->orderBy('id')->get(),
            // Tanggal batas yang akan berlaku bila berkas dikembalikan hari ini.
            'batasBaru' => HariKerja::tambah(Carbon::today(), config('sisdavet.batas_perbaikan_hari_kerja')),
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

    public function kembalikan(KeputusanVerifikasiRequest $request, Cavet $cavet): RedirectResponse
    {
        Gate::authorize('verifikasi', $cavet);
        $pengguna = $request->user();

        $hasil = $this->layanan->kembalikan($cavet, $pengguna, $request->ttdAtasan(), $request->validated('catatan'));
        $tujuan = $pengguna->punyaPeran(KodePeran::TP1) ? 'TP-II' : 'pemohon';
        $batas = $hasil->riwayatTerakhir()->value('batas_perbaikan');

        return redirect()->route('verifikasi.index')->with(
            'berhasil',
            "Berkas {$cavet->nama} dikembalikan ke {$tujuan}. Batas perbaikan ".Carbon::parse($batas)->translatedFormat('j F Y').'.',
        );
    }

    public function tolak(KeputusanVerifikasiRequest $request, Cavet $cavet): RedirectResponse
    {
        Gate::authorize('verifikasi', $cavet);

        $this->layanan->tolak($cavet, $request->user(), $request->ttdAtasan(), $request->validated('catatan'));

        return redirect()->route('verifikasi.index')->with('berhasil', "Berkas {$cavet->nama} ditolak.");
    }

    public function ajukanUlang(Request $request, Cavet $cavet): RedirectResponse
    {
        Gate::authorize('verifikasi', $cavet);

        $this->layanan->ajukanUlang($cavet, $request->user());

        return redirect()->route('verifikasi.index')->with('berhasil', "Perbaikan cavet {$cavet->nama} berhasil diajukan ulang ke TP-I.");
    }
}
