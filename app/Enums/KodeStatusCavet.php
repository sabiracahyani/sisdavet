<?php

namespace App\Enums;

// Kode di tabel status_cavet. Label mengikuti docs/DESIGN.md bagian lencana status.
enum KodeStatusCavet: string
{
    case DRAFT = 'DRAFT';
    case DIAJUKAN_KE_TP1 = 'DIAJUKAN_KE_TP1';
    case DIKEMBALIKAN = 'DIKEMBALIKAN';
    case DITOLAK = 'DITOLAK';
    case DITERUSKAN_KE_PUSAT = 'DITERUSKAN_KE_PUSAT';
    case MENUNGGU_PENETAPAN = 'MENUNGGU_PENETAPAN';
    case MS = 'MS';
    case TMS = 'TMS';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::DIAJUKAN_KE_TP1 => 'Diajukan ke TP-I',
            self::DIKEMBALIKAN => 'Dikembalikan',
            self::DITOLAK => 'Ditolak',
            self::DITERUSKAN_KE_PUSAT => 'Diteruskan ke Pusat',
            self::MENUNGGU_PENETAPAN => 'Menunggu penetapan',
            self::MS => 'Memenuhi syarat',
            self::TMS => 'Tidak memenuhi syarat',
        };
    }

    /**
     * Status yang membolehkan NIK yang sama didaftarkan lagi sebagai cavet baru.
     * Dipakai indeks unik parsial cavet.nik.
     */
    // TODO validasi: Q-02 (apakah DITOLAK boleh mendaftar ulang)
    public static function bolehDaftarUlang(): array
    {
        return [self::TMS, self::DITOLAK];
    }
}
