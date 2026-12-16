<?php

namespace Database\Seeders;

use App\Support\RiwayatSnapshot;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Ada snapshot data apotek: riwayat dimuat apa adanya, lalu penjualan baru ditambahkan
        // sampai hari ini. Tanpa snapshot: rantai seeder data riil + simulasi seperti semula.
        if (RiwayatSnapshot::exists()) {
            $this->call([
                RoleSeeder::class,
                RiwayatSnapshotSeeder::class,
                TransaksiHarianSeeder::class,
            ]);

            return;
        }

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
