<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * Urutan penting: master data dulu, baru transaksi.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,               // 1. Default system users for login
            ChartOfAccountSeeder::class,     // 2. Standard Chart of Accounts (COA)
            FixedAssetCategorySeeder::class, // 3. Standard Fixed Asset Categories
            // CutoffDataSeeder::class,      // Dinonaktifkan: Database transaksi dibuat bersih (fresh). Setup dilakukan via Modul Master.
        ]);
    }
}
