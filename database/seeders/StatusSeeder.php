<?php

namespace Database\Seeders;

use App\Enums\KodeStatusCavet;
use App\Enums\KodeStatusPengajuan;
use App\Models\StatusCavet;
use App\Models\StatusPengajuan;
use Illuminate\Database\Seeder;

/**
 * Baris status sudah diisi di migration karena indeks unik parsial cavet.nik membutuhkannya.
 * Seeder ini hanya memastikan nama label sesuai enum. Tidak menambah status baru.
 */
class StatusSeeder extends Seeder
{
    public function run(): void
    {
        foreach (KodeStatusCavet::cases() as $status) {
            StatusCavet::updateOrCreate(['kode' => $status->value], ['nama' => $status->label()]);
        }

        foreach (KodeStatusPengajuan::cases() as $status) {
            StatusPengajuan::updateOrCreate(['kode' => $status->value], ['nama' => $status->label()]);
        }
    }
}
