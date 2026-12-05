<?php

namespace App\Support;

use App\Services\DashboardService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Pencarian dan filter daftar veteran (FR-015). Dipakai daftar dan ekspor CSV,
 * sehingga berkas ekspor selalu berisi baris yang sama dengan daftar yang sedang ditampilkan.
 * Nilai di luar pilihan yang sah diabaikan, bukan menghasilkan galat.
 */
class FilterVeteran
{
    public const STATUS = ['hidup' => 'Hidup', 'meninggal' => 'Meninggal'];

    public function __construct(
        public readonly string $cari = '',
        public readonly ?string $jenis = null,
        public readonly ?int $provinsi = null,
        public readonly ?string $status = null,
    ) {}

    public static function dariRequest(Request $request): self
    {
        $jenis = (string) $request->query('jenis', '');
        $status = (string) $request->query('status', '');
        $provinsi = (int) $request->query('provinsi', 0);

        return new self(
            cari: trim((string) $request->query('cari', '')),
            jenis: in_array($jenis, DashboardService::URUTAN_JENIS, true) ? $jenis : null,
            provinsi: $provinsi > 0 ? $provinsi : null,
            status: array_key_exists($status, self::STATUS) ? $status : null,
        );
    }

    public function aktif(): bool
    {
        return $this->cari !== '' || $this->jenis !== null || $this->provinsi !== null || $this->status !== null;
    }

    /** Parameter URL filter yang sedang aktif, untuk tautan ekspor. */
    public function parameter(): array
    {
        return array_filter([
            'cari' => $this->cari,
            'jenis' => $this->jenis,
            'provinsi' => $this->provinsi,
            'status' => $this->status,
        ], fn ($nilai) => $nilai !== null && $nilai !== '');
    }

    /** Terapkan ke query veteran yang sudah dibatasi cakupan (Veteran::dalamCakupan). */
    public function terapkan(Builder $query): Builder
    {
        // NPV boleh diketik dengan titik (21.000.001) atau tanpa titik.
        $angka = preg_replace('/\D/', '', $this->cari);

        return $query
            // Pencarian NPV atau NIK. Kata kunci tanpa angka tidak cocok dengan veteran mana pun.
            ->when($this->cari !== '' && $angka === '', fn ($q) => $q->whereRaw('1 = 0'))
            ->when($angka !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('npv', 'like', "{$angka}%")
                ->orWhereHas('cavet', fn ($c) => $c->where('nik', 'like', "{$angka}%"))))
            // Jenis veteran diturunkan lewat golongan, tidak disimpan di veteran.
            ->when($this->jenis !== null, fn ($q) => $q->whereHas('golongan.jenisVeteran', fn ($j) => $j->where('kode', $this->jenis)))
            // Provinsi domisili (cavet.provinsi_id), sama dengan dasar hitung dashboard.
            ->when($this->provinsi !== null, fn ($q) => $q->whereHas('cavet', fn ($c) => $c->where('provinsi_id', $this->provinsi)))
            ->when($this->status !== null, fn ($q) => $q->where('hidup', $this->status === 'hidup'));
    }
}
