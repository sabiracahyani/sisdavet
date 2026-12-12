<?php

namespace App\Http\Controllers;

use App\Enums\KodeStatusPengajuan;
use App\Enums\PeruntukanDokumen;
use App\Http\Requests\SimpanAhliWarisRequest;
use App\Http\Requests\UbahTanggalMeninggalRequest;
use App\Models\DetailPengajuanAhliWaris;
use App\Models\HubunganKeluarga;
use App\Models\JenisDokumen;
use App\Models\PengajuanAhliWaris;
use App\Models\Veteran;
use App\Services\PengajuanAhliWarisService;
use App\Support\HariKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Pengajuan ahli waris: cari veteran, buat draft, kelola ahli waris, lihat detail (UC-13, FR-018).
class PengajuanAhliWarisController extends Controller
{
    public function __construct(private PengajuanAhliWarisService $layanan) {}

    /**
     * Langkah 1: cari veteran dengan NPV atau NIK di satuan sendiri.
     * Langkah 2: veteran dipilih (?veteran=id), form pengajuan tampil bila tidak ada pengajuan aktif (BR-21).
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', PengajuanAhliWaris::class);
        $pengguna = $request->user();

        $cari = trim((string) $request->query('cari', ''));
        $angka = preg_replace('/\D/', '', $cari);
        $hasil = null;

        if ($cari !== '') {
            // Pencarian tepat NPV atau NIK, hanya veteran yang didaftarkan satuan ini.
            $hasil = Veteran::dalamCakupan($pengguna)
                ->with(['cavet:id,nama,nik,satuan_id', 'golongan.jenisVeteran'])
                ->when($angka === '', fn ($q) => $q->whereRaw('1 = 0'))
                ->when($angka !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('npv', $angka)
                    ->orWhereHas('cavet', fn ($c) => $c->where('nik', $angka))))
                ->limit(10)
                ->get();
        }

        // Veteran yang sudah punya pengajuan aktif atau disetujui tidak diberi tombol Pilih (BR-21).
        $pengajuanAda = $hasil ? $this->layanan->pengajuanPenghalang($hasil->pluck('id')) : collect();

        $veteran = null;
        $penghalang = null;

        if ($request->filled('veteran')) {
            $veteran = Veteran::with(['cavet.satuan:id,nama', 'golongan.jenisVeteran'])->findOrFail((int) $request->query('veteran'));
            Gate::authorize('create', [PengajuanAhliWaris::class, $veteran]);

            try {
                $this->layanan->pastikanTidakAdaPengajuanAktif($veteran);
            } catch (ValidationException $e) {
                $penghalang = $e->errors()['veteran_id'][0];
            }
        }

        return view('ahli-waris.create', [
            'cari' => $cari,
            'hasil' => $hasil,
            'pengajuanAda' => $pengajuanAda,
            'veteran' => $veteran,
            'penghalang' => $penghalang,
            'hubungan' => HubunganKeluarga::orderBy('id')->get(),
        ]);
    }

    public function store(SimpanAhliWarisRequest $request): RedirectResponse
    {
        $veteran = Veteran::with('cavet:id,nama,nik,satuan_id')->findOrFail((int) $request->validated('veteran_id'));
        Gate::authorize('create', [PengajuanAhliWaris::class, $veteran]);

        $pengajuan = $this->layanan->buat($request->user(), $veteran, $request->dataAhliWaris());

        return redirect()->route('ahli-waris.show', $pengajuan)->with(
            'berhasil',
            "Pengajuan ahli waris untuk {$veteran->cavet->nama} tersimpan sebagai draft. Lengkapi dokumen lalu teruskan ke TP-I.",
        );
    }

    public function show(Request $request, PengajuanAhliWaris $pengajuan): View
    {
        Gate::authorize('view', $pengajuan);

        $pengajuan->load([
            'veteran.cavet.satuan:id,nama',
            'veteran.cavet.provinsi',
            'veteran.golongan.jenisVeteran',
            'status',
            'riwayatTerakhir',
            'detail.ahliWaris',
            'detail.hubunganKeluarga',
            'dokumen.jenisDokumen',
            'riwayatStatus' => fn ($q) => $q->latest('created_at')->latest('id'),
            'riwayatStatus.statusAsal',
            'riwayatStatus.statusTujuan',
            'riwayatStatus.pengguna.satuan:id,nama',
        ]);

        // Alasan penolakan Pusat hanya dibawa ke tampilan untuk Admin Pusat. TODO validasi: Q-19
        if (! Gate::allows('lihatAlasanPusat', PengajuanAhliWaris::class)) {
            $pengajuan->catatan = null;
        }

        $status = $pengajuan->status->kode;

        return view('ahli-waris.show', [
            'pengajuan' => $pengajuan,
            'kekurangan' => in_array($status, [KodeStatusPengajuan::DRAFT, KodeStatusPengajuan::DIKEMBALIKAN], true)
                ? $this->layanan->kekurangan($pengajuan)
                : [],
            'jenisDokumen' => JenisDokumen::where('peruntukan', PeruntukanDokumen::AHLI_WARIS)->orderBy('id')->get(),
            'hubungan' => HubunganKeluarga::orderBy('id')->get(),
            'batasBaru' => HariKerja::tambah(Carbon::today(), config('sisdavet.batas_perbaikan_hari_kerja')),
        ]);
    }

    public function update(UbahTanggalMeninggalRequest $request, PengajuanAhliWaris $pengajuan): RedirectResponse
    {
        Gate::authorize('update', $pengajuan);

        $this->layanan->ubahTanggalMeninggal($pengajuan, $request->validated('tanggal_meninggal'));

        return redirect()->route('ahli-waris.show', $pengajuan)->with('berhasil', 'Tanggal meninggal tersimpan.');
    }

    public function tambahAhliWaris(SimpanAhliWarisRequest $request, PengajuanAhliWaris $pengajuan): RedirectResponse
    {
        Gate::authorize('update', $pengajuan);

        $detail = $this->layanan->tambahAhliWaris($pengajuan, $request->dataAhliWaris());

        return redirect()->route('ahli-waris.show', $pengajuan)
            ->with('berhasil', "Ahli waris {$detail->ahliWaris->nama} ditambahkan.");
    }

    public function hapusAhliWaris(PengajuanAhliWaris $pengajuan, DetailPengajuanAhliWaris $detail): RedirectResponse
    {
        Gate::authorize('update', $pengajuan);

        // Baris ahli waris harus milik pengajuan di alamat.
        abort_unless($detail->pengajuan_ahli_waris_id === $pengajuan->id, 404);

        $nama = $detail->ahliWaris->nama;
        $this->layanan->hapusAhliWaris($detail);

        return redirect()->route('ahli-waris.show', $pengajuan)->with('berhasil', "Ahli waris {$nama} dilepas dari pengajuan.");
    }
}
