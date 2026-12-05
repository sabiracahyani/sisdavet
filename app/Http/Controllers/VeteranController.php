<?php

namespace App\Http\Controllers;

use App\Models\Cavet;
use App\Models\JenisVeteran;
use App\Models\Provinsi;
use App\Models\Veteran;
use App\Services\DashboardService;
use App\Support\FilterVeteran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Data veteran baca saja (UC-09, FR-015, BR-20). Tidak ada rute ubah atau hapus.
class VeteranController extends Controller
{
    /** Relasi yang ditampilkan di daftar dan berkas ekspor. */
    private const RELASI_DAFTAR = [
        'cavet:id,nama,nik,satuan_id,provinsi_id',
        'cavet.satuan:id,nama',
        'cavet.provinsi:id,nama',
        'golongan.jenisVeteran',
    ];

    public function index(Request $request): View
    {
        $pengguna = $request->user();
        $filter = FilterVeteran::dariRequest($request);

        $veteran = $filter->terapkan(Veteran::dalamCakupan($pengguna))
            ->with(self::RELASI_DAFTAR)
            ->latest('id')
            ->paginate(config('sisdavet.per_halaman')[0])
            ->withQueryString();

        return view('veteran.index', [
            'veteran' => $veteran,
            'filter' => $filter,
            'pilihanJenis' => JenisVeteran::whereIn('kode', DashboardService::URUTAN_JENIS)->get(['kode', 'nama'])
                ->sortBy(fn ($j) => array_search($j->kode, DashboardService::URUTAN_JENIS, true))
                ->values(),
            // Hanya provinsi domisili yang punya veteran dalam cakupan pengguna, agar TP tidak melihat pilihan di luar wilayahnya.
            'pilihanProvinsi' => Provinsi::whereIn('id', Cavet::dalamCakupan($pengguna)->whereHas('veteran')->select('provinsi_id'))
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }

    /**
     * Ekspor CSV daftar veteran sesuai filter yang aktif dan cakupan pengguna.
     * Pemisah titik koma dan BOM UTF-8 agar langsung terbaca Excel berbahasa Indonesia.
     */
    public function ekspor(Request $request): StreamedResponse
    {
        $query = FilterVeteran::dariRequest($request)
            ->terapkan(Veteran::dalamCakupan($request->user()))
            ->with(self::RELASI_DAFTAR);

        $namaBerkas = 'data-veteran-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['No', 'Nama', 'NPV', 'NIK', 'Jenis veteran', 'Golongan', 'Provinsi domisili', 'Satuan pendaftar', 'Status', 'Tanggal meninggal'], ';');

            $nomor = 0;
            // Dibaca per 500 baris agar memori tetap kecil walau datanya banyak.
            foreach ($query->lazyByIdDesc(500) as $v) {
                fputcsv($keluaran, [
                    ++$nomor,
                    self::selTeks($v->cavet->nama),
                    self::selAngka($v->npv_tampil),
                    self::selAngka($v->cavet->nik),
                    DashboardService::LABEL_JENIS[$v->golongan->jenisVeteran->kode] ?? $v->golongan->jenisVeteran->nama,
                    self::selTeks($v->golongan->nama),
                    self::selTeks($v->cavet->provinsi->nama),
                    self::selTeks($v->cavet->satuan->nama),
                    $v->hidup ? 'Hidup' : 'Meninggal',
                    $v->tanggal_meninggal?->format('d-m-Y') ?? '',
                ], ';');
            }

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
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

    /**
     * NIK dan NPV ditulis sebagai rumus teks ="...". Tanpa ini Excel mengubah NIK 16 digit
     * menjadi notasi ilmiah dan membuang digit terakhir, serta membaca NPV bertitik sebagai angka ribuan.
     */
    private static function selAngka(string $nilai): string
    {
        return '="'.preg_replace('/[^0-9.]/', '', $nilai).'"';
    }

    /** Isian bebas yang diawali = + - @ diberi tanda kutip agar tidak dijalankan sebagai rumus oleh Excel. */
    private static function selTeks(string $nilai): string
    {
        return preg_match('/^[=+\-@\t\r]/', $nilai) ? "'".$nilai : $nilai;
    }
}
