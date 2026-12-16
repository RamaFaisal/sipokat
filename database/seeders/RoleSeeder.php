<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public const ADMIN = 'admin';

    public const PETUGAS = 'petugas';

    public const PEMILIK = 'pemilik';

    private const WRITE = ['ViewAny', 'View', 'Create', 'Update', 'Delete'];

    private const READ = ['ViewAny', 'View'];

    public function run(): void
    {
        Artisan::call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
            '--option' => 'permissions',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->sync(self::ADMIN, Permission::pluck('name')->all());
        $this->sync(self::PETUGAS, $this->petugasPermissions());
        $this->sync(self::PEMILIK, $this->pemilikPermissions());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function petugasPermissions(): array
    {
        return array_merge(
            $this->for(self::WRITE, ['PurchaseOrder', 'ReceiveOrder', 'Order', 'MedicineStockOpname']),
            $this->for(self::READ, ['Medicine', 'Unit', 'Supplier', 'MedicineStock', 'SawCriteria']),
            $this->sharedPages(),
            $this->widgets(),
        );
    }

    private function pemilikPermissions(): array
    {
        return array_merge(
            $this->for(self::READ, ['MedicineStock', 'SawCriteria']),
            $this->sharedPages(),
            $this->laporanPages(),
            $this->widgets(),
        );
    }

    private function sharedPages(): array
    {
        return [
            'View:Dashboard',
            'View:MedicineStockDetail',
            'View:SawCalculation',
        ];
    }

    private function laporanPages(): array
    {
        return [
            'View:LaporanRekap',
            'View:LaporanKedaluwarsa',
            'View:LaporanStokObat',
            'View:LaporanPembelianPbf',
            'View:LaporanOpname',
            'View:LaporanMoving',
        ];
    }

    private function widgets(): array
    {
        return [
            'View:RingkasanStatWidget',
            'View:SawTop10RestockWidget',
            'View:LowStockMedicinesWidget',
            'View:ExpiringMedicinesWidget',
            'View:SalesSummaryWidget',
        ];
    }

    private function for(array $prefixes, array $subjects): array
    {
        $names = [];
        foreach ($subjects as $subject) {
            foreach ($prefixes as $prefix) {
                $names[] = $prefix.':'.$subject;
            }
        }

        return $names;
    }

    private function sync(string $roleName, array $permissions): void
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

        $existing = Permission::whereIn('name', array_unique($permissions))->pluck('name')->all();

        if (($missing = array_diff(array_unique($permissions), $existing)) !== []) {
            $this->command?->warn("RoleSeeder [{$roleName}]: permission tidak ditemukan, dilewati: ".implode(', ', $missing));
        }

        $role->syncPermissions($existing);
    }
}
