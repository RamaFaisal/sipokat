<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            MasterDataSeeder::class,
            PbfJatengSeeder::class,
            SawCriteriaSeeder::class,
            MedicineDataSeeder::class,
            FakturNpmSeeder::class,
            PurchaseOrderSeeder::class,
            SimulasiPenjualanSeeder::class,
            TransaksiHarianSeeder::class,
        ]);
    }
}
