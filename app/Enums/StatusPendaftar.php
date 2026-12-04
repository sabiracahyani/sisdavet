<?php

namespace App\Enums;

// Isian FV-1. Boleh kosong.
enum StatusPendaftar: string
{
    case PENSIUNAN = 'PENSIUNAN';
    case VETERAN_MURNI = 'VETERAN_MURNI';

    public function label(): string
    {
        return match ($this) {
            self::PENSIUNAN => 'Pensiunan',
            self::VETERAN_MURNI => 'Veteran murni',
        };
    }
}
