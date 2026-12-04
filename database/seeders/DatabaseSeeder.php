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

        // Veteran demo fiktif untuk dashboard. Pengujian otomatis membuat datanya sendiri
        // agar hitungan di tiap pengujian tidak tercampur data demo.
        if (! App::environment(['production', 'testing'])) {
            $this->call(DemoVeteranSeeder::class);
        }
    }
}
