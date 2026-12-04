<?php

namespace Database\Seeders;

use App\Enums\KodePeran;
use App\Models\Peran;
use Illuminate\Database\Seeder;

// Tiga peran saja (BR-24). Appendix D PRD.
class PeranSeeder extends Seeder
{
    public function run(): void
    {
        foreach (KodePeran::cases() as $peran) {
            Peran::updateOrCreate(['kode' => $peran->value], ['nama' => $peran->label()]);
        }
    }
}
