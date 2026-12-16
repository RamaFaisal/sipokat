<?php

namespace Database\Seeders;

use App\Support\RiwayatSnapshot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Memuat snapshot data apotek (lihat App\Support\RiwayatSnapshot) apa adanya: ID, tanggal,
 * HPP, dan nomor dokumen asli. Menggantikan rantai MasterData → MedicineData → FakturNpm →
 * PurchaseOrder → SimulasiPenjualan; penjualan setelah tanggal snapshot ditambahkan oleh
 * TransaksiHarianSeeder. Butuh RoleSeeder lebih dulu (peran dicocokkan lewat nama).
 *
 * Snapshot menyertakan data uji yang ada di basis data peneliti (4 obat, 1 PBF, 7 penjualan,
 * 2 PO), sesuai keputusan peneliti 2026-12-16: data server sama persis dengan data lokal.
 */
class RiwayatSnapshotSeeder extends Seeder
{
    private const CHUNK = 200;

    /** Snapshot tidak membawa hash password; samakan dengan password awal UserSeeder. */
    private const DEFAULT_PASSWORD = 'password';

    public function run(): void
    {
        if (! RiwayatSnapshot::exists()) {
            $this->command?->warn('RiwayatSnapshotSeeder: berkas snapshot tidak ada, dilewati.');

            return;
        }

        if (DB::table('medicines')->exists()) {
            $this->command?->info('RiwayatSnapshotSeeder: data obat sudah ada, dilewati.');

            return;
        }

        $counts = [];

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use (&$counts) {
                foreach (RiwayatSnapshot::TABLES as $table) {
                    $rows = RiwayatSnapshot::read($table);

                    // Beberapa migrasi sudah mengisi master (kategori, satuan). Isi itu diganti
                    // snapshot supaya ID yang dirujuk obat dan transaksi tetap sama.
                    DB::table($table)->delete();

                    if ($table === 'users') {
                        $password = Hash::make(self::DEFAULT_PASSWORD);
                        $rows = array_map(fn (array $row) => ['password' => $password] + $row, $rows);
                    }

                    foreach (array_chunk($rows, self::CHUNK) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }

                    $counts[$table] = count($rows);
                }

                $this->restoreRoles();
                $this->restoreSettings();
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info(sprintf(
            'RiwayatSnapshotSeeder: %d obat, %d penjualan, %d penerimaan, %d PO, %d opname, %d baris kartu stok.',
            $counts['medicines'], $counts['orders'], $counts['receive_orders'],
            $counts['purchase_orders'], $counts['medicine_stock_opnames'], $counts['medicine_stocks'],
        ));
    }

    private function restoreRoles(): void
    {
        $roleIds = Role::query()->pluck('id', 'name');

        foreach (RiwayatSnapshot::read(RiwayatSnapshot::ROLES_FILE) as $row) {
            $roleId = $roleIds[$row['role']] ?? null;

            if ($roleId === null) {
                continue;
            }

            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => $roleId,
                'model_type' => $row['model_type'],
                'model_id' => $row['model_id'],
            ]);
        }
    }

    private function restoreSettings(): void
    {
        foreach (RiwayatSnapshot::read(RiwayatSnapshot::SETTINGS_FILE) as $row) {
            DB::table('settings')->updateOrInsert(
                ['group' => $row['group'], 'name' => $row['name']],
                ['locked' => $row['locked'], 'payload' => $row['payload'], 'updated_at' => now()],
            );
        }
    }
}
