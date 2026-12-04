<?php

namespace App\Http\Controllers;

use App\Models\Veteran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Data veteran baca saja (UC-09, FR-015, BR-20). Tidak ada rute ubah atau hapus.
class VeteranController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        // NPV boleh diketik dengan titik (21.000.001) atau tanpa titik.
        $angka = preg_replace('/\D/', '', $cari);

        $veteran = Veteran::dalamCakupan($request->user())
            ->with(['cavet:id,nama,nik,satuan_id', 'cavet.satuan:id,nama', 'golongan.jenisVeteran'])
            // Pencarian NPV atau NIK (FR-015). Kata kunci tanpa angka tidak cocok dengan veteran mana pun.
            ->when($cari !== '' && $angka === '', fn ($q) => $q->whereRaw('1 = 0'))
            ->when($angka !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('npv', 'like', "{$angka}%")
                ->orWhereHas('cavet', fn ($c) => $c->where('nik', 'like', "{$angka}%"))))
            ->latest('id')
            ->paginate(config('sisdavet.per_halaman')[0])
            ->withQueryString();

        return view('veteran.index', ['veteran' => $veteran, 'cari' => $cari]);
    }

    public function show(Veteran $veteran): View
    {
        Gate::authorize('view', $veteran);

        $veteran->load([
            'golongan.jenisVeteran',
            'cavet.satuan:id,nama', 'cavet.kategori', 'cavet.provinsi',
            // Kolom alasan_tms tidak diperlukan di sini. Penetapan veteran selalu MS.
            'cavet.penetapan' => fn ($q) => $q->select(['id', 'cavet_id', 'pengguna_id', 'hasil', 'tanggal_sidang', 'nomor_berita_acara', 'created_at']),
            'cavet.penetapan.pengguna:id,nama',
            // Pengajuan ahli waris veteran ini. Ahli waris dari pengajuan DISETUJUI tampil sebagai ahli waris tercatat (FR-020).
            'pengajuanAhliWaris' => fn ($q) => $q->latest('id'),
            'pengajuanAhliWaris.status',
            'pengajuanAhliWaris.detail.ahliWaris',
            'pengajuanAhliWaris.detail.hubunganKeluarga',
        ]);

        return view('veteran.show', ['veteran' => $veteran]);
    }
}
