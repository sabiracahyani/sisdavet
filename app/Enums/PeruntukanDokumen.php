<?php

namespace App\Enums;

enum PeruntukanDokumen: string
{
    case CAVET = 'CAVET';
    // Bagian C blanko litring, hanya untuk cavet berpredikat Anumerta (FR-025).
    case CAVET_ANUMERTA = 'CAVET_ANUMERTA';
    case AHLI_WARIS = 'AHLI_WARIS';
}
