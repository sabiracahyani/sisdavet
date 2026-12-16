<?php

namespace App\Support;

use App\Models\Pengguna;
use Illuminate\Support\Facades\Route;

/**
 * Menu sidebar per peran mengikuti Appendix C PRD.
 * Item hanya tampil bila rutenya sudah ada, agar tidak ada tautan ke halaman yang belum dibangun.
 * Sprint berikutnya cukup membuat rute bernama sesuai daftar ini.
 */
class MenuNavigasi
{
    private const ITEM = [
        ['label' => 'Dashboard', 'rute' => 'dashboard', 'aktif' => 'dashboard', 'ikon' => 'dashboard', 'grup' => 'Umum', 'peran' => ['TP2', 'TP1', 'PUSAT']],
        ['label' => 'Data cavet', 'rute' => 'cavet.index', 'aktif' => 'cavet.*', 'ikon' => 'berkas', 'grup' => 'Cavet', 'peran' => ['TP2', 'TP1', 'PUSAT']],
        ['label' => 'Penelitian dan penyaringan (litring)', 'rute' => 'verifikasi.index', 'aktif' => 'verifikasi.*', 'ikon' => 'periksa', 'grup' => 'Cavet', 'peran' => ['TP2', 'TP1']],
        ['label' => 'Verifikasi akhir', 'rute' => 'verifikasi-akhir.index', 'aktif' => 'verifikasi-akhir.*', 'ikon' => 'periksa', 'grup' => 'Cavet', 'peran' => ['PUSAT']],
        ['label' => 'Penetapan', 'rute' => 'penetapan.index', 'aktif' => 'penetapan.*', 'ikon' => 'tetapkan', 'grup' => 'Cavet', 'peran' => ['PUSAT']],
        ['label' => 'Data veteran', 'rute' => 'veteran.index', 'aktif' => 'veteran.*', 'ikon' => 'orang', 'grup' => 'Veteran', 'peran' => ['TP2', 'TP1', 'PUSAT']],
        ['label' => 'Ajukan ahli waris', 'rute' => 'ahli-waris.create', 'aktif' => 'ahli-waris.create', 'ikon' => 'berkas', 'grup' => 'Ahli waris', 'peran' => ['TP2']],
        ['label' => 'Litring ahli waris', 'rute' => 'ahli-waris.verifikasi.index', 'aktif' => 'ahli-waris.verifikasi.*', 'ikon' => 'periksa', 'grup' => 'Ahli waris', 'peran' => ['TP2', 'TP1']],
        ['label' => 'Penetapan ahli waris', 'rute' => 'ahli-waris.penetapan.index', 'aktif' => 'ahli-waris.penetapan.*', 'ikon' => 'tetapkan', 'grup' => 'Ahli waris', 'peran' => ['PUSAT']],
        // TODO validasi: Q-08 (UC-11 dipertahankan atau dihapus)
        ['label' => 'Manajemen pengguna', 'rute' => 'pengguna.index', 'aktif' => 'pengguna.*', 'ikon' => 'orang', 'grup' => 'Pengaturan', 'peran' => ['PUSAT']],
    ];

    /**
     * Item menu untuk pengguna, dikelompokkan per grup.
     *
     * @return array<string, array<int, array{label: string, rute: string, aktif: string, ikon: string}>>
     */
    public static function untuk(Pengguna $pengguna): array
    {
        $peran = $pengguna->kodePeran()->value;
        $hasil = [];

        foreach (self::ITEM as $item) {
            if (! in_array($peran, $item['peran'], true) || ! Route::has($item['rute'])) {
                continue;
            }

            $hasil[$item['grup']][] = $item;
        }

        return $hasil;
    }
}
