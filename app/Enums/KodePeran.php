<?php

namespace App\Enums;

// Peran hanya tiga (BR-24). Nilai kode tersimpan di peran.kode.
enum KodePeran: string
{
    case TP2 = 'TP2';
    case TP1 = 'TP1';
    case PUSAT = 'PUSAT';

    public function label(): string
    {
        return match ($this) {
            self::TP2 => 'Operator TP-II',
            self::TP1 => 'Operator TP-I',
            self::PUSAT => 'Admin Pusat',
        };
    }
}
