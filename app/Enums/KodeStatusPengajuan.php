<?php

namespace App\Enums;

// Kode di tabel status_pengajuan.
// TODO validasi: Q-06 (daftar status final pengajuan ahli waris)
enum KodeStatusPengajuan: string
{
    case DRAFT = 'DRAFT';
    case DIAJUKAN_KE_TP1 = 'DIAJUKAN_KE_TP1';
    case DIKEMBALIKAN = 'DIKEMBALIKAN';
    case DITERUSKAN_KE_PUSAT = 'DITERUSKAN_KE_PUSAT';
    case DISETUJUI = 'DISETUJUI';
    case DITOLAK = 'DITOLAK';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::DIAJUKAN_KE_TP1 => 'Diajukan ke TP-I',
            self::DIKEMBALIKAN => 'Dikembalikan',
            self::DITERUSKAN_KE_PUSAT => 'Diteruskan ke Pusat',
            self::DISETUJUI => 'Disetujui',
            self::DITOLAK => 'Ditolak',
        };
    }
}
