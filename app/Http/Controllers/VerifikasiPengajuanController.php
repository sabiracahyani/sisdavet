<?php

namespace App\Http\Controllers;

use App\Enums\KodePeran;
use App\Http\Requests\KeputusanVerifikasiRequest;
use App\Models\PengajuanAhliWaris;
use App\Policies\PengajuanAhliWarisPolicy;
use App\Services\PengajuanAhliWarisService;
use App\Support\AntreanPengajuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Verifikasi pengajuan ahli waris TP-II dan TP-I (UC-14, FR-019). Panel keputusan ada di layar detail.
class VerifikasiPengajuanController extends Controller
{
    public function __construct(private PengajuanAhliWarisService $layanan) {}

    public function index(Request $request): View
    {
        $tp1 = $request->user()->punyaPeran(KodePeran::TP1);

        return view('ahli-waris.antrean', [
            'pengajuan' => AntreanPengajuan::untuk($request, PengajuanAhliWarisPolicy::statusAntrean($request->user()->kodePeran())),
            'cari' => trim((string) $request->query('cari', '')),
            'ringkasan' => AntreanPengajuan::ringkasan($request->user()),
            'judul' => 'Verifikasi ahli waris',
            'keterangan' => $tp1
                ? 'Pengajuan yang diajukan TP-II di bawah satuan Anda.'
                : 'Pengajuan draft di satuan Anda.',
            'ruteIndex' => 'ahli-waris.verifikasi.index',
            'kosongJudul' => $tp1 ? 'Tidak ada pengajuan yang menunggu verifikasi TP-I.' : 'Tidak ada pengajuan yang menunggu verifikasi.',
            'kosongKeterangan' => $tp1
                ? 'Pengajuan tampil di sini setelah TP-II di bawah satuan Anda meneruskannya.'
                : 'Buat pengajuan lewat menu Ajukan ahli waris. Pengajuan draft akan tampil di sini.',
        ]);
    }

    public function teruskan(KeputusanVerifikasiRequest $request, PengajuanAhliWaris $pengajuan): RedirectResponse
    {
        // Nama dimuat sebelum otorisasi: policy hanya memuat cavet:id,satuan_id sehingga nama kosong di pesan hasil.
        $nama = $this->namaVeteran($pengajuan);
        Gate::authorize('verifikasi', $pengajuan);
        $pengguna = $request->user();

        if ($pengguna->punyaPeran(KodePeran::TP1)) {
            $this->layanan->teruskanTp1($pengajuan, $pengguna, $request->ttdAtasan());
            $pesan = "Pengajuan ahli waris {$nama} berhasil diteruskan ke Pusat.";
        } else {
            $this->layanan->teruskanTp2($pengajuan, $pengguna, $request->ttdAtasan());
            $pesan = "Pengajuan ahli waris {$nama} berhasil diteruskan ke TP-I.";
        }

        return redirect()->route('ahli-waris.verifikasi.index')->with('berhasil', $pesan);
    }

    public function tolak(KeputusanVerifikasiRequest $request, PengajuanAhliWaris $pengajuan): RedirectResponse
    {
        $nama = $this->namaVeteran($pengajuan);
        Gate::authorize('verifikasi', $pengajuan);

        $this->layanan->tolak($pengajuan, $request->user(), $request->ttdAtasan(), $request->validated('catatan'));

        return redirect()->route('ahli-waris.verifikasi.index')
            ->with('berhasil', "Pengajuan ahli waris {$nama} ditolak. TP-II dapat mengajukannya kembali sebagai pengajuan baru.");
    }

    private function namaVeteran(PengajuanAhliWaris $pengajuan): string
    {
        return $pengajuan->load('veteran.cavet:id,nama,satuan_id')->veteran->cavet->nama;
    }
}
