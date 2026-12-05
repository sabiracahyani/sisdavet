<?php

namespace App\Http\Controllers;

use App\Enums\KodePeran;
use App\Enums\KodeStatusPengajuan;
use App\Http\Requests\TetapkanPengajuanRequest;
use App\Models\PengajuanAhliWaris;
use App\Policies\PengajuanAhliWarisPolicy;
use App\Services\PengajuanAhliWarisService;
use App\Support\AntreanPengajuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Penetapan pengajuan ahli waris oleh Admin Pusat (UC-15, FR-020). Form hasil ada di layar detail.
class PenetapanPengajuanController extends Controller
{
    public function index(Request $request): View
    {
        return view('ahli-waris.antrean', [
            'pengajuan' => AntreanPengajuan::untuk($request, PengajuanAhliWarisPolicy::statusAntrean(KodePeran::PUSAT)),
            'cari' => trim((string) $request->query('cari', '')),
            'ringkasan' => AntreanPengajuan::ringkasan($request->user()),
            'judul' => 'Penetapan ahli waris',
            'keterangan' => 'Pengajuan yang diteruskan TP-I. Catat hasil sidang Pusat setelah sidang dilaksanakan.',
            'ruteIndex' => 'ahli-waris.penetapan.index',
            'kosongJudul' => 'Tidak ada pengajuan yang menunggu penetapan.',
            'kosongKeterangan' => 'Pengajuan tampil di sini setelah TP-I meneruskannya ke Pusat.',
        ]);
    }

    public function store(TetapkanPengajuanRequest $request, PengajuanAhliWaris $pengajuan, PengajuanAhliWarisService $layanan): RedirectResponse
    {
        Gate::authorize('tetapkan', $pengajuan);

        $hasil = KodeStatusPengajuan::from($request->validated('hasil'));
        $layanan->tetapkan($pengajuan, $request->user(), $hasil, $request->validated('alasan'));
        $nama = $pengajuan->veteran->cavet->nama;

        $pesan = $hasil === KodeStatusPengajuan::DISETUJUI
            ? "Pengajuan ahli waris {$nama} disetujui. Status veteran tercatat meninggal."
            : "Pengajuan ahli waris {$nama} ditolak.";

        return redirect()->route('ahli-waris.penetapan.index')->with('berhasil', $pesan);
    }
}
