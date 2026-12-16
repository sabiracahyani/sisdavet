<?php

namespace App\Support;

use App\Enums\KodeStatusCavet;
use App\Models\Cavet;
use App\Models\StatusCavet;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

/**
 * Daftar antrean cavet untuk satu atau beberapa status: dalam cakupan pengguna,
 * pencarian nama, NIK, atau nomor pendaftaran, urut dari yang paling lama menunggu, jumlah baris per halaman lewat PerHalaman.
 * Dipakai antrean verifikasi TP, verifikasi akhir, dan penetapan.
 */
class AntreanCavet
{
    /** @param  KodeStatusCavet[]  $status */
    public static function untuk(Request $request, array $status): LengthAwarePaginator
    {
        $cari = trim((string) $request->query('cari', ''));
        $idStatus = array_map(fn (KodeStatusCavet $kode) => StatusCavet::idDari($kode), $status);

        return Cavet::dalamCakupan($request->user())
            ->whereIn('status_cavet_id', $idStatus)
            ->with(['satuan:id,nama', 'status'])
            ->when($cari !== '', function ($q) use ($cari) {
                $pola = addcslashes($cari, '%_\\');
                $q->where(fn ($q) => $q->where('nama', 'ilike', "%{$pola}%")
                    ->orWhere('nik', 'like', "{$pola}%")
                    ->orWhere('nomor_pendaftaran', 'ilike', "%{$pola}%"));
            })
            ->oldest('updated_at')
            ->oldest('id')
            ->paginate(PerHalaman::dari($request))
            ->withQueryString();
    }
}
