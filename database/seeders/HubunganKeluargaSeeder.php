<?php

namespace Database\Seeders;

use App\Models\HubunganKeluarga;
use Illuminate\Database\Seeder;

// Sesuai regulasi yang dibaca. Aturan lebih dari satu istri [Perlu Validasi Pusvet]. TODO validasi: Q-19
class HubunganKeluargaSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Suami atau istri', 'Anak kandung', 'Orang tua kandung'] as $nama) {
            HubunganKeluarga::updateOrCreate(['nama' => $nama]);
        }
    }
}
