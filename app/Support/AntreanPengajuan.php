<?php

namespace App\Support;

use App\Enums\KodeStatusPengajuan;
use App\Models\PengajuanAhliWaris;
use App\Models\Pengguna;
use App\Models\StatusPengajuan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

/**
 * Antrean pengajuan ahli waris untuk beberapa status: dalam cakupan pengguna, pencarian nama veteran,
 * NIK veteran, atau NPV, urut dari yang paling lama menunggu, 15 baris per halaman.
 * Dipakai antrean verifikasi TP dan antrean penetapan Pusat.
 */
class AntreanPengajuan
{
    /** @param  KodeStatusPengajuan[]  $status */
    public static function untuk(Request $request, array $status): LengthAwarePaginator
    {
        $cari = trim((string) $request->query('cari', ''));
        $idStatus = array_map(fn (KodeStatusPengajuan $kode) => StatusPengajuan::idDari($kode), $status);
        $angka = preg_replace('/\D/', '', $cari);

        return PengajuanAhliWaris::dalamCakupan($request->user())
            ->whereIn('status_pengajuan_id', $idStatus)
            ->with([
                'veteran:id,cavet_id,npv',
                'veteran.cavet:id,nama,nik,satuan_id',
                'veteran.cavet.satuan:id,nama',
                'status',
                'riwayatTerakhir',
            ])
            ->when($cari !== '', function ($q) use ($cari, $angka) {
                $pola = addcslashes($cari, '%_\\');
                $q->whereHas('veteran', fn ($v) => $v
                    ->whereHas('cavet', fn ($c) => $c->where('nama', 'ilike', "%{$pola}%")
                        ->when($angka !== '', fn ($c) => $c->orWhere('nik', 'like', "{$angka}%")))
                    ->when($angka !== '', fn ($v) => $v->orWhere('npv', 'like', "{$angka}%")));
            })
            ->oldest('updated_at')
            ->oldest('id')
            ->paginate(config('sisdavet.per_halaman')[0])
            ->withQueryString();
    }

    /**
     * Jumlah seluruh pengajuan dalam cakupan pengguna, tidak hanya yang ada di antrean.
     * Dalam proses berarti belum ditetapkan dan belum ditolak (termasuk draft dan yang dikembalikan).
     *
     * @return array{total: int, disetujui: int, ditolak: int, proses: int}
     */
    public static function ringkasan(Pengguna $pengguna): array
    {
        $jumlah = PengajuanAhliWaris::dalamCakupan($pengguna)
            ->groupBy('status_pengajuan_id')
            ->selectRaw('status_pengajuan_id, count(*) as jumlah')
            ->pluck('jumlah', 'status_pengajuan_id');

        $total = (int) $jumlah->sum();
        $disetujui = (int) ($jumlah[StatusPengajuan::idDari(KodeStatusPengajuan::DISETUJUI)] ?? 0);
        $ditolak = (int) ($jumlah[StatusPengajuan::idDari(KodeStatusPengajuan::DITOLAK)] ?? 0);

        return [
            'total' => $total,
            'disetujui' => $disetujui,
            'ditolak' => $ditolak,
            'proses' => $total - $disetujui - $ditolak,
        ];
    }
}
