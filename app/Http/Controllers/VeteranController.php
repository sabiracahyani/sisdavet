<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatatKepRequest;
use App\Models\Cavet;
use App\Models\Provinsi;
use App\Models\Veteran;
use App\Services\DashboardService;
use App\Support\FilterVeteran;
use App\Support\PerHalaman;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\LazyCollection;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Data veteran baca saja (UC-09, FR-015, BR-20). Satu-satunya perubahan: pencatatan KEP oleh Admin Pusat (FR-026).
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
            ->paginate(PerHalaman::dari($request))
            ->withQueryString();

        return view('veteran.index', [
            'veteran' => $veteran,
            'filter' => $filter,
            // Enam kelompok yang sama dengan dashboard (BR-19).
            'pilihanJenis' => collect(DashboardService::URUTAN_JENIS)->map(fn (string $kode) => (object) ['kode' => $kode]),
            // Hanya provinsi domisili yang punya veteran dalam cakupan pengguna, agar TP tidak melihat pilihan di luar wilayahnya.
            'pilihanProvinsi' => Provinsi::whereIn('id', Cavet::dalamCakupan($pengguna)->whereHas('veteran')->select('provinsi_id'))
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }

    /** Judul kolom berkas ekspor dan halaman cetak. */
    private const KOLOM_EKSPOR = ['No', 'Nama', 'NPV', 'NIK', 'Jenis veteran', 'Golongan', 'Provinsi domisili', 'Satuan pendaftar', 'Status', 'Tanggal meninggal'];

    /**
     * Ekspor CSV daftar veteran sesuai filter yang aktif dan cakupan pengguna.
     * Pemisah titik koma dan BOM UTF-8 agar langsung terbaca Excel berbahasa Indonesia.
     */
    public function ekspor(Request $request): StreamedResponse
    {
        $query = $this->queryEkspor($request);

        return response()->streamDownload(function () use ($query) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, self::KOLOM_EKSPOR, ';');

            foreach (self::barisEkspor($query) as $baris) {
                // NIK dan NPV (kolom ketiga dan keempat) ditulis sebagai teks, isian bebas dinetralkan.
                fputcsv($keluaran, array_map(
                    fn ($nilai, $indeks) => match (true) {
                        in_array($indeks, [2, 3], true) => self::selAngka($nilai),
                        is_string($nilai) => self::selTeks($nilai),
                        default => $nilai,
                    },
                    $baris,
                    array_keys($baris),
                ), ';');
            }

            fclose($keluaran);
        }, self::namaBerkas('csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Ekspor Excel (.xlsx) dengan isi yang sama dengan CSV. Semua isian ditulis sebagai sel teks,
     * jadi NIK dan NPV tetap utuh dan isian yang diawali = tidak dijalankan sebagai rumus.
     * Berkas ditulis ke folder sementara lalu dikirim dan dihapus.
     */
    public function eksporExcel(Request $request): BinaryFileResponse
    {
        $query = $this->queryEkspor($request);
        $path = tempnam(sys_get_temp_dir(), 'veteran-');

        $penulis = new XlsxWriter;
        $penulis->openToFile($path);
        $tebal = (new Style)->setFontBold();
        $penulis->addRow(Row::fromValues(self::KOLOM_EKSPOR, $tebal));

        foreach (self::barisEkspor($query) as $baris) {
            $penulis->addRow(new Row(array_map(
                fn ($nilai) => is_int($nilai) ? new NumericCell($nilai, null) : new StringCell($nilai, null),
                $baris,
            )));
        }

        $penulis->close();

        return response()->download($path, self::namaBerkas('xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * Halaman cetak berisi seluruh baris pada filter yang aktif. Dialog cetak browser terbuka otomatis,
     * dan pengguna memilih "Simpan sebagai PDF" untuk mendapatkan berkas PDF (tanpa pustaka PDF di server).
     */
    public function cetak(Request $request): View
    {
        $pengguna = $request->user();
        $filter = FilterVeteran::dariRequest($request);

        $keteranganFilter = array_filter([
            $filter->cari !== '' ? 'Kata kunci "'.$filter->cari.'"' : null,
            $filter->jenis ? 'Jenis '.DashboardService::LABEL_JENIS[$filter->jenis] : null,
            $filter->provinsi ? 'Provinsi '.(Provinsi::whereKey($filter->provinsi)->value('nama') ?? '-') : null,
            $filter->status ? 'Status '.FilterVeteran::STATUS[$filter->status] : null,
            $filter->kep ? FilterVeteran::KEP[$filter->kep] : null,
        ]);

        return view('veteran.cetak', [
            'kolom' => array_slice(self::KOLOM_EKSPOR, 0, 9),
            'baris' => self::barisEkspor($this->queryEkspor($request)),
            'pengguna' => $pengguna,
            'cakupan' => $pengguna->satuanTerjangkauIds() === null ? 'Seluruh satuan' : 'Satuan dalam cakupan '.$pengguna->satuan->nama,
            'keteranganFilter' => $keteranganFilter,
            'filter' => $filter,
        ]);
    }

    /** Query bersama untuk CSV, Excel, dan cetak: filter yang aktif, dibatasi cakupan pengguna. */
    private function queryEkspor(Request $request): Builder
    {
        return FilterVeteran::dariRequest($request)
            ->terapkan(Veteran::dalamCakupan($request->user()))
            ->with(self::RELASI_DAFTAR);
    }

    /**
     * Baris data mentah, urut sama dengan daftar (terbaru dulu). Dibaca per 500 baris agar memori tetap kecil.
     *
     * @return LazyCollection<int, array{0: int, 1: string, 2: string, 3: string, 4: string, 5: string, 6: string, 7: string, 8: string, 9: string}>
     */
    private static function barisEkspor(Builder $query): LazyCollection
    {
        $nomor = 0;

        // Penghitung dioper sebagai referensi. Fungsi panah (fn) menyalin nilainya, sehingga nomor tidak bertambah.
        return $query->lazyByIdDesc(500)->map(function (Veteran $v) use (&$nomor) {
            return [
                ++$nomor,
                $v->cavet->nama,
                $v->npv_tampil,
                $v->cavet->nik,
                // Predikat Anumerta ditulis lengkap (misalnya Anumerta Dwikora), bukan kelompoknya.
                DashboardService::LABEL_JENIS[$v->golongan->jenisVeteran->kode] ?? $v->golongan->jenisVeteran->nama,
                $v->golongan->nama,
                $v->cavet->provinsi->nama,
                $v->cavet->satuan->nama,
                $v->hidup ? 'Hidup' : 'Meninggal',
                $v->tanggal_meninggal?->format('d-m-Y') ?? '',
            ];
        });
    }

    private static function namaBerkas(string $ekstensi): string
    {
        return 'data-veteran-'.now()->format('Ymd-His').'.'.$ekstensi;
    }

    /**
     * Catat atau koreksi KEP Menhan (FR-026). Bukan perubahan status, jadi tidak menulis riwayat.
     */
    public function catatKep(CatatKepRequest $request, Veteran $veteran): RedirectResponse
    {
        Gate::authorize('view', $veteran);
        Gate::authorize('catatKep', Veteran::class);

        $baru = $veteran->menungguKep();
        $veteran->update($request->safe()->only(['nomor_kep', 'tanggal_kep', 'nomor_urut_kep']));

        return redirect()
            ->route('veteran.show', $veteran)
            ->with('berhasil', ($baru ? 'KEP tercatat' : 'KEP diperbarui')." untuk veteran {$veteran->cavet->nama}.");
    }

    public function show(Veteran $veteran): View
    {
        Gate::authorize('view', $veteran);

        $veteran->load([
            'golongan.jenisVeteran',
            'cavet.satuan:id,nama', 'cavet.kategori', 'cavet.provinsi',
            'cavet.ahliWaris.ahliWaris', 'cavet.ahliWaris.hubunganKeluarga',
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
