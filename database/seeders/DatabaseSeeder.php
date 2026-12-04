<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Data master (Appendix D PRD).
        $this->call([
            PeranSeeder::class,
            ProvinsiSeeder::class,
            KategoriSeeder::class,
            JenisVeteranSeeder::class,
            JenisDokumenSeeder::class,
            HubunganKeluargaSeeder::class,
            StatusSeeder::class,
        ]);

        // Data demo fiktif. Tidak dijalankan di produksi.
        if (! App::environment('production')) {
            $this->call(DemoSeeder::class);
        }
    }
}
