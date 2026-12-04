<?php

namespace App\Enums;

enum TingkatSatuan: string
{
    case PUSAT = 'PUSAT';
    case TP1 = 'TP1';
    case TP2 = 'TP2';

    public function label(): string
    {
        return match ($this) {
            self::PUSAT => 'Pusat',
            self::TP1 => 'TP-I',
            self::TP2 => 'TP-II',
        };
    }
}
