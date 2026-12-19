<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Data awal (master) yang dibutuhkan aplikasi. Aman dijalankan ulang. */
    public function run(): void
    {
        $this->call([
            MasterDataSeeder::class,
            AdminUserSeeder::class,
            KnowledgeBaseSeeder::class,
        ]);

        // Data contoh hanya untuk demo online (DEMO_MODE=true)
        if (config('smileit.demo')) {
            $this->call(DemoSeeder::class);
        }
    }
}
