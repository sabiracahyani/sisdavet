<?php

namespace App\Services;

use App\Models\Cavet;
use App\Models\JenisVeteran;
use App\Models\Pengguna;
use App\Models\Provinsi;
use App\Models\Satuan;
use App\Models\StatusCavet;
use App\Support\PetaProvinsi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Statistik dashboard (FR-016, BR-18, BR-19, BR-27).
 *
 * Cakupan mengikuti BR-08: veteran dihitung bila cavet asalnya didaftarkan satuan dalam cakupan pengguna.
 * Sebaran provinsi memakai domisili (cavet.provinsi_id), bukan provinsi satuan pendaftar (keputusan D-6).
 * Jenis veteran diturunkan lewat golongan.jenis_veteran_id, tidak disimpan di veteran.
 */
class DashboardService
{
    /** Urutan jenis veteran di ubin dan tabel (BR-19). */
    public const URUTAN_JENIS = ['PKRI', 'TRIKORA', 'DWIKORA', 'SEROJA', 'PERDAMAIAN'];

    /** Label pendek jenis veteran sesuai penyebutan di DESIGN.md bagian Dashboard. */
    public const LABEL_JENIS = [
        'PKRI' => 'PKRI',
        'TRIKORA' => 'Trikora',
        'DWIKORA' => 'Dwikora',
        'SEROJA' => 'Seroja',
        'PERDAMAIAN' => 'Perdamaian',
    ];

    /**
     * Jumlah veteran per provinsi domisili dan per jenis, dalam satu query.
     *
     * @param  bool|null  $hidup  true hanya hidup, false hanya meninggal, null semua
     * @param  int|null  $tahun  tahun penetapan MS (tanggal sidang), null semua tahun
     * @return Collection<int, object{provinsi_id: int, kode_jenis: string, jumlah: int}>
     */
    public function hitungVeteran(Pengguna $pengguna, ?bool $hidup, ?int $tahun = null): Collection
    {
        $idSatuan = $pengguna->satuanTerjangkauIds();

        return DB::table('veteran')
            ->join('cavet', 'cavet.id', '=', 'veteran.cavet_id')
            ->join('golongan', 'golongan.id', '=', 'veteran.golongan_id')
            ->join('jenis_veteran', 'jenis_veteran.id', '=', 'golongan.jenis_veteran_id')
            ->whereNull('cavet.deleted_at')
            ->when($idSatuan !== null, fn ($q) => $q->whereIn('cavet.satuan_id', $idSatuan))
            ->when($hidup !== null, fn ($q) => $q->where('veteran.hidup', $hidup))
            // Tahun diambil dari tanggal sidang penetapan MS yang melahirkan data veteran.
            // TODO validasi: dasar tahun (tanggal sidang atau tanggal KEP) belum dikonfirmasi Pusvet.
            ->when($tahun !== null, fn ($q) => $q
                ->join('penetapan_cavet', 'penetapan_cavet.cavet_id', '=', 'cavet.id')
                ->whereYear('penetapan_cavet.tanggal_sidang', $tahun))
            ->groupBy('cavet.provinsi_id', 'jenis_veteran.kode')
            ->get(['cavet.provinsi_id', 'jenis_veteran.kode as kode_jenis', DB::raw('count(*) as jumlah')])
            ->map(function ($baris) {
                $baris->jumlah = (int) $baris->jumlah;

                return $baris;
            });
    }

    /**
     * Seluruh data dashboard untuk satu pengguna dan satu filter.
     *
     * @return array{
     *     jenis: Collection,
     *     ringkasan: array<string, int>,
     *     total: int,
     *     provinsi: Collection,
     *     ambang: int[],
     *     cavetPerStatus: Collection,
     * }
     */
    public function untuk(Pengguna $pengguna, ?bool $hidup, ?int $tahun = null): array
    {
        $hitungan = $this->hitungVeteran($pengguna, $hidup, $tahun);
        $jenis = JenisVeteran::whereIn('kode', self::URUTAN_JENIS)->get(['id', 'kode', 'nama'])
            ->sortBy(fn ($j) => array_search($j->kode, self::URUTAN_JENIS, true))
            ->values();

        $ringkasan = array_fill_keys(self::URUTAN_JENIS, 0);
        foreach ($hitungan as $baris) {
            $ringkasan[$baris->kode_jenis] = ($ringkasan[$baris->kode_jenis] ?? 0) + $baris->jumlah;
        }

        $provinsi = $this->sebaranProvinsi($pengguna, $hitungan);
        $maksimum = (int) $provinsi->where('dalamCakupan', true)->max('jumlah');

        return [
            'jenis' => $jenis,
            'ringkasan' => $ringkasan,
            'total' => array_sum($ringkasan),
            'provinsi' => $provinsi,
            'ambang' => PetaProvinsi::ambang($maksimum),
            'cavetPerStatus' => $this->cavetPerStatus($pengguna),
        ];
    }

    /**
     * Tahun penetapan yang punya veteran dalam cakupan pengguna, terbaru dulu. Dipakai sebagai pilihan filter.
     *
     * @return int[]
     */
    public function pilihanTahun(Pengguna $pengguna): array
    {
        $idSatuan = $pengguna->satuanTerjangkauIds();

        return DB::table('veteran')
            ->join('cavet', 'cavet.id', '=', 'veteran.cavet_id')
            ->join('penetapan_cavet', 'penetapan_cavet.cavet_id', '=', 'cavet.id')
            ->whereNull('cavet.deleted_at')
            ->when($idSatuan !== null, fn ($q) => $q->whereIn('cavet.satuan_id', $idSatuan))
            ->selectRaw('distinct extract(year from penetapan_cavet.tanggal_sidang)::int as tahun')
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($t) => (int) $t)
            ->all();
    }

    /**
     * Baris per provinsi untuk peta, tabel, dan rincian.
     * Provinsi di luar cakupan TP tidak membawa angka (jumlah null).
     * Provinsi dalam cakupan TP: provinsi satuan dalam cakupan, ditambah provinsi domisili veteran dalam cakupan.
     */
    private function sebaranProvinsi(Pengguna $pengguna, Collection $hitungan): Collection
    {
        $perProvinsi = $hitungan->groupBy('provinsi_id');

        $idDalamCakupan = $pengguna->satuanTerjangkauIds() === null
            ? null
            : Satuan::dalamCakupan($pengguna)->whereNotNull('provinsi_id')->pluck('provinsi_id')
                ->merge($perProvinsi->keys())
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();

        return Provinsi::orderBy('nama')->get(['id', 'nama'])->map(function (Provinsi $provinsi) use ($perProvinsi, $idDalamCakupan) {
            $dalamCakupan = $idDalamCakupan === null || in_array($provinsi->id, $idDalamCakupan, true);
            $baris = $perProvinsi->get($provinsi->id, collect());
            $perJenis = array_fill_keys(self::URUTAN_JENIS, 0);

            foreach ($baris as $b) {
                $perJenis[$b->kode_jenis] = $b->jumlah;
            }

            $peta = PetaProvinsi::untuk($provinsi->nama);

            return (object) [
                'id' => $provinsi->id,
                'nama' => $peta['nama'] ?? $provinsi->nama,
                'bentuk' => $peta['d'] ?? null,
                'dalamCakupan' => $dalamCakupan,
                'jumlah' => $dalamCakupan ? array_sum($perJenis) : null,
                'perJenis' => $dalamCakupan ? $perJenis : null,
            ];
        });
    }

    /**
     * Jumlah cavet per status dalam cakupan, termasuk status yang masih nol.
     *
     * @return Collection<int, object{label: string, jumlah: int}>
     */
    private function cavetPerStatus(Pengguna $pengguna): Collection
    {
        $jumlah = Cavet::dalamCakupan($pengguna)
            ->groupBy('status_cavet_id')
            ->selectRaw('status_cavet_id, count(*) as jumlah')
            ->pluck('jumlah', 'status_cavet_id');

        return StatusCavet::orderBy('id')->get(['id', 'kode'])->map(fn (StatusCavet $status) => (object) [
            'label' => $status->kode->label(),
            'jumlah' => (int) ($jumlah[$status->id] ?? 0),
        ]);
    }
}
