<?php

namespace App\Http\Controllers;

use App\Enums\KodeStatusCavet;
use App\Http\Requests\SimpanCavetRequest;
use App\Http\Requests\SimpanAhliWarisRequest;
use App\Models\AhliWarisCavet;
use App\Models\Cavet;
use App\Models\HubunganKeluarga;
use App\Models\JenisDokumen;
use App\Models\JenisVeteran;
use App\Models\Kategori;
use App\Models\Provinsi;
use App\Models\StatusCavet;
use App\Services\CavetService;
use App\Support\PerHalaman;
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

        $cavet = Cavet::dalamCakupan($pengguna)
            ->with(['satuan:id,nama', 'status', 'riwayatTerakhir'])
            ->when($cari !== '', function ($q) use ($cari) {
                $pola = addcslashes($cari, '%_\\');
                $q->where(fn ($q) => $q->where('nama', 'ilike', "%{$pola}%")
                    ->orWhere('nik', 'like', "{$pola}%")
                    ->orWhere('nomor_pendaftaran', 'ilike', "%{$pola}%"));
            })
            ->when($statusDipilih, fn ($q) => $q->where('status_cavet_id', StatusCavet::idDari($statusDipilih)))
            ->latest('updated_at')
            ->latest('id')
            ->paginate(PerHalaman::dari($request))
            ->withQueryString();

        return view('cavet.index', [
            'cavet' => $cavet,
            'cari' => $cari,
            'statusDipilih' => $statusDipilih,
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
            'satuan:id,nama', 'kategori', 'provinsi', 'golongan.jenisVeteran', 'status',
            'dokumen.jenisDokumen', 'ahliWaris.ahliWaris', 'ahliWaris.hubunganKeluarga',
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

        // Riwayat terakhir memuat catatan untuk cavet DITOLAK.
        $cavet->setRelation('riwayatTerakhir', $cavet->riwayatStatus->first());

        return view('cavet.show', [
            'cavet' => $cavet,
            'tab' => $tab,
            'jenisDokumen' => JenisDokumen::untukCavet($cavet),
            'hubungan' => HubunganKeluarga::orderBy('id')->get(['id', 'nama']),
        ]);
    }

    public function edit(Cavet $cavet): View
    {
        Gate::authorize('update', $cavet);
        $cavet->load('riwayatTerakhir', 'golongan');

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

    // Tambah ahli waris Cavet Anumerta (FR-025). Hanya selama DRAFT, mengikuti aturan ubah.
    public function tambahAhliWaris(SimpanAhliWarisRequest $request, Cavet $cavet): RedirectResponse
    {
        Gate::authorize('update', $cavet);

        $data = $request->dataAhliWaris();
        $this->layanan->tambahAhliWaris($cavet, $data);

        return redirect()
            ->route('cavet.show', $cavet)
            ->with('berhasil', "Ahli waris {$data['nama']} ditambahkan.");
    }

    public function hapusAhliWaris(Cavet $cavet, AhliWarisCavet $ahliWaris): RedirectResponse
    {
        Gate::authorize('update', $cavet);
        abort_unless($ahliWaris->cavet_id === $cavet->id, 404);

        $nama = $ahliWaris->ahliWaris->nama;
        $this->layanan->hapusAhliWaris($ahliWaris);

        return redirect()
            ->route('cavet.show', $cavet)
            ->with('berhasil', "Ahli waris {$nama} dilepas dari cavet.");
    }

    // Data pilihan untuk form tambah dan ubah.
    private function pilihanForm(): array
    {
        return [
            'kategori' => Kategori::orderBy('id')->get(['id', 'kode', 'nama']),
            'provinsi' => Provinsi::orderBy('nama')->get(['id', 'nama']),
            // Predikat adalah jenis veteran (BR-27), urut sesuai seeder.
            'jenisVeteran' => JenisVeteran::orderBy('id')->get(['id', 'kode', 'nama']),
        ];
    }
}
