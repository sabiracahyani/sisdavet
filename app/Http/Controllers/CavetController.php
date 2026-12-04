<?php

namespace App\Http\Controllers;

use App\Enums\KodeStatusCavet;
use App\Enums\PeruntukanDokumen;
use App\Http\Requests\SimpanCavetRequest;
use App\Models\Cavet;
use App\Models\Golongan;
use App\Models\JenisDokumen;
use App\Models\Kategori;
use App\Models\Provinsi;
use App\Models\StatusCavet;
use App\Services\CavetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Data cavet: daftar, tambah, detail, ubah, hapus (FR-003, FR-004, FR-005, FR-008).
class CavetController extends Controller
{
    public function __construct(private CavetService $layanan) {}

    public function index(Request $request): View
    {
        $pengguna = $request->user();

        $cari = trim((string) $request->query('cari', ''));
        $statusDipilih = KodeStatusCavet::tryFrom((string) $request->query('status', ''));
        $perHalaman = in_array((int) $request->query('per_halaman'), config('sisdavet.per_halaman'), true)
            ? (int) $request->query('per_halaman')
            : config('sisdavet.per_halaman')[0];

        $cavet = Cavet::dalamCakupan($pengguna)
            ->with(['satuan:id,nama', 'status', 'riwayatTerakhir'])
            ->when($cari !== '', function ($q) use ($cari) {
                $pola = addcslashes($cari, '%_\\');
                $q->where(fn ($q) => $q->where('nama', 'ilike', "%{$pola}%")->orWhere('nik', 'like', "{$pola}%"));
            })
            ->when($statusDipilih, fn ($q) => $q->where('status_cavet_id', StatusCavet::idDari($statusDipilih)))
            ->latest('updated_at')
            ->latest('id')
            ->paginate($perHalaman)
            ->withQueryString();

        return view('cavet.index', [
            'cavet' => $cavet,
            'cari' => $cari,
            'statusDipilih' => $statusDipilih,
            'perHalaman' => $perHalaman,
            'adaFilter' => $cari !== '' || $statusDipilih !== null,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Cavet::class);

        return view('cavet.create', ['cavet' => new Cavet, ...$this->pilihanForm()]);
    }

    public function store(SimpanCavetRequest $request): RedirectResponse
    {
        Gate::authorize('create', Cavet::class);

        $cavet = $this->layanan->daftar($request->user(), $request->validated());

        return redirect()
            ->route('cavet.show', [$cavet, 'tab' => 'dokumen'])
            ->with('berhasil', "Cavet {$cavet->nama} tersimpan sebagai draft. Lanjutkan dengan mengunggah dokumen.");
    }

    public function show(Request $request, Cavet $cavet): View
    {
        Gate::authorize('view', $cavet);

        $tab = in_array($request->query('tab'), ['data', 'dokumen', 'riwayat'], true) ? $request->query('tab') : 'data';

        $cavet->load([
            'satuan:id,nama', 'kategori', 'provinsi', 'usulGolongan.jenisVeteran', 'status',
            'dokumen.jenisDokumen',
            'riwayatStatus' => fn ($q) => $q->with(['statusAsal', 'statusTujuan', 'pengguna.satuan'])->latest('created_at')->latest('id'),
        ]);

        // Alasan TMS hanya dibaca dari database untuk Admin Pusat (BR-06, NFR-S4).
        // Untuk peran lain kolomnya tidak dipilih sama sekali, jadi tidak mungkin ikut tampil.
        $kolomPenetapan = ['id', 'cavet_id', 'pengguna_id', 'hasil', 'tanggal_sidang', 'nomor_berita_acara', 'created_at'];
        if (Gate::allows('lihatAlasanTms', Cavet::class)) {
            $kolomPenetapan[] = 'alasan_tms';
        }
        $cavet->load([
            'penetapan' => fn ($q) => $q->select($kolomPenetapan),
            'penetapan.pengguna:id,nama',
            'veteran:id,cavet_id,npv',
        ]);

        // Riwayat terakhir memuat catatan untuk cavet DIKEMBALIKAN atau DITOLAK.
        $cavet->setRelation('riwayatTerakhir', $cavet->riwayatStatus->first());

        return view('cavet.show', [
            'cavet' => $cavet,
            'tab' => $tab,
            'jenisDokumen' => JenisDokumen::where('peruntukan', PeruntukanDokumen::CAVET)->orderBy('id')->get(),
        ]);
    }

    public function edit(Cavet $cavet): View
    {
        Gate::authorize('update', $cavet);
        $cavet->load('riwayatTerakhir');

        return view('cavet.edit', ['cavet' => $cavet, ...$this->pilihanForm()]);
    }

    public function update(SimpanCavetRequest $request, Cavet $cavet): RedirectResponse
    {
        Gate::authorize('update', $cavet);

        $this->layanan->ubah($cavet, $request->validated());

        return redirect()
            ->route('cavet.show', $cavet)
            ->with('berhasil', "Perubahan data cavet {$cavet->nama} tersimpan.");
    }

    public function destroy(Cavet $cavet): RedirectResponse
    {
        Gate::authorize('delete', $cavet);

        $this->layanan->hapus($cavet);

        return redirect()
            ->route('cavet.index')
            ->with('berhasil', "Draft cavet {$cavet->nama} dihapus.");
    }

    // Data pilihan untuk form tambah dan ubah.
    private function pilihanForm(): array
    {
        return [
            'kategori' => Kategori::orderBy('id')->get(['id', 'nama']),
            'provinsi' => Provinsi::orderBy('nama')->get(['id', 'nama']),
            // Golongan dikelompokkan per jenis veteran untuk optgroup (DESIGN.md bagian 6).
            'golonganPerJenis' => Golongan::with('jenisVeteran')->orderBy('jenis_veteran_id')->orderBy('kode')->get()
                ->groupBy(fn (Golongan $g) => $g->jenisVeteran->kode),
        ];
    }
}
