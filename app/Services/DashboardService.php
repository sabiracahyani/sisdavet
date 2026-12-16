<?php

namespace App\Services;

use App\Models\Cavet;
use App\Models\JenisVeteran;
use App\Models\Pengguna;
use App\Models\Provinsi;
use App\Models\Satuan;
use App\Models\StatusCavet;
use App\Models\Veteran;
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
    /**
     * Urutan kelompok jenis veteran di ubin dan tabel (BR-19). Kelima predikat Anumerta dijumlahkan
     * dalam kelompok ANUMERTA karena Pasal 3 Permenhan 10/2016 menjadikan Anumerta jenis tersendiri.
     */
    public const URUTAN_JENIS = ['PKRI', 'TRIKORA', 'DWIKORA', 'SEROJA', 'PERDAMAIAN', 'ANUMERTA'];

    /** Label pendek kelompok sesuai penyebutan di DESIGN.md bagian Dashboard. */
    public const LABEL_JENIS = [
        'PKRI' => 'PKRI',
        'TRIKORA' => 'Trikora',
        'DWIKORA' => 'Dwikora',
        'SEROJA' => 'Seroja',
        'PERDAMAIAN' => 'Perdamaian',
        'ANUMERTA' => 'Anumerta',
    ];

    /** Keterangan di bawah angka ubin ringkasan. */
    public const NAMA_JENIS = [
        'PKRI' => 'Pejuang Kemerdekaan RI',
        'TRIKORA' => 'Pembela Trikora',
        'DWIKORA' => 'Pembela Dwikora',
        'SEROJA' => 'Pembela Seroja',
        'PERDAMAIAN' => 'Perdamaian RI',
        'ANUMERTA' => 'Lima predikat Anumerta',
    ];

    /** Ekspresi SQL kode kelompok dari jenis_veteran.kode. */
    public const SQL_KELOMPOK = "case when jenis_veteran.kode like 'ANUMERTA\\_%' then 'ANUMERTA' else jenis_veteran.kode end";

    /** Kelompok dashboard untuk satu kode jenis veteran. */
    public static function kelompok(string $kodeJenis): string
    {
        return JenisVeteran::kodeAnumerta($kodeJenis) ? 'ANUMERTA' : $kodeJenis;
    }

    /**
     * Jumlah veteran per provinsi domisili dan per jenis, dalam satu query.
     *
     * @param  bool|null  $hidup  true hanya hidup, false hanya meninggal, null semua
     * @param  int|null  $tahun  tahun KEP Menhan (tanggal_kep), null semua tahun termasuk yang menunggu KEP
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
            // Tahun diambil dari tanggal KEP Menhan (keputusan Pusvet, 16 Desember 2026). Veteran yang belum
            // punya KEP hanya terhitung pada "Semua tahun" (FR-016).
            ->when($tahun !== null, fn ($q) => $q->whereYear('veteran.tanggal_kep', $tahun))
            ->groupByRaw('cavet.provinsi_id, '.self::SQL_KELOMPOK)
            ->get(['cavet.provinsi_id', DB::raw(self::SQL_KELOMPOK.' as kode_jenis'), DB::raw('count(*) as jumlah')])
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
        $jenis = collect(self::URUTAN_JENIS)->map(fn (string $kode) => (object) ['kode' => $kode, 'nama' => self::NAMA_JENIS[$kode]]);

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
            'menungguKep' => $this->jumlahMenungguKep($pengguna, $hidup),
        ];
    }

    /** Veteran ber-NPV dalam cakupan yang KEP-nya belum dicatat (FR-016, FR-026). Tidak bergantung filter tahun. */
    public function jumlahMenungguKep(Pengguna $pengguna, ?bool $hidup): int
    {
        return Veteran::dalamCakupan($pengguna)
            ->whereNull('tanggal_kep')
            ->whereHas('cavet')
            ->when($hidup !== null, fn ($q) => $q->where('hidup', $hidup))
            ->count();
    }

    /**
     * Tahun KEP yang punya veteran dalam cakupan pengguna, terbaru dulu. Dipakai sebagai pilihan filter.
     *
     * @return int[]
     */
    public function pilihanTahun(Pengguna $pengguna): array
    {
        $idSatuan = $pengguna->satuanTerjangkauIds();

        return DB::table('veteran')
            ->join('cavet', 'cavet.id', '=', 'veteran.cavet_id')
            ->whereNull('cavet.deleted_at')
            ->whereNotNull('veteran.tanggal_kep')
            ->when($idSatuan !== null, fn ($q) => $q->whereIn('cavet.satuan_id', $idSatuan))
            ->selectRaw('distinct extract(year from veteran.tanggal_kep)::int as tahun')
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
