<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Salinan data apotek (master + seluruh transaksi) dengan ID dan tanggal asli, disimpan
 * sebagai JSON di database/seeders/data/snapshot. Diekspor dari basis data peneliti dengan
 * `sipokat:snapshot:export` dan dimuat ulang oleh RiwayatSnapshotSeeder, supaya riwayat
 * transaksi sama persis di mana pun dan kapan pun seed dijalankan.
 */
class RiwayatSnapshot
{
    /**
     * Urutan mengikuti ketergantungan foreign key: master dulu, lalu dokumen, lalu ledger.
     * Tabel sistem (sesi, cache, antrean, notifikasi, impor/ekspor) sengaja tidak ikut.
     */
    public const TABLES = [
        'medicine_categories',
        'units',
        'suppliers',
        'users',
        'medicines',
        'saw_criteria',
        'purchase_orders',
        'purchase_order_items',
        'receive_orders',
        'receive_order_items',
        'orders',
        'order_items',
        'medicine_stock_opnames',
        'medicine_stocks',
        // Merujuk lapisan di medicine_stocks (layer_stock_id), jadi dimuat sesudahnya.
        'medicine_stock_opname_items',
    ];

    /** Peran user disimpan dengan nama peran, karena ID peran dibuat ulang oleh RoleSeeder. */
    public const ROLES_FILE = 'model_has_roles';

    /** Pengaturan dibuat oleh migrasi settings, jadi hanya nilainya yang ditimpa (kunci group + name). */
    public const SETTINGS_FILE = 'settings';

    public static function directory(): string
    {
        return database_path('seeders/data/snapshot');
    }

    public static function exists(): bool
    {
        return is_file(self::path('medicines'));
    }

    public static function path(string $name): string
    {
        return self::directory().DIRECTORY_SEPARATOR.$name.'.json';
    }

    /**
     * @return array<string, int> jumlah baris per berkas
     */
    public static function export(): array
    {
        if (! is_dir(self::directory())) {
            mkdir(self::directory(), 0755, true);
        }

        $counts = [];

        foreach (self::TABLES as $table) {
            $rows = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();

            if ($table === 'users') {
                // Repo publik: hash password dan token sesi tidak ikut. Seeder mengisi
                // password bawaan yang sama dengan UserSeeder.
                $rows = array_map(fn (array $row) => ['password' => null, 'remember_token' => null] + $row, $rows);
            }

            $counts[$table] = self::write($table, $rows);
        }

        $roles = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->orderBy('model_has_roles.model_id')
            ->get(['roles.name as role', 'model_has_roles.model_type', 'model_has_roles.model_id'])
            ->map(fn ($row) => (array) $row)
            ->all();
        $counts[self::ROLES_FILE] = self::write(self::ROLES_FILE, $roles);

        $settings = DB::table('settings')
            ->orderBy('id')
            ->get(['group', 'name', 'locked', 'payload'])
            ->map(fn ($row) => (array) $row)
            ->all();
        $counts[self::SETTINGS_FILE] = self::write(self::SETTINGS_FILE, $settings);

        return $counts;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function read(string $name): array
    {
        $path = self::path($name);

        if (! is_file($path)) {
            throw new RuntimeException("Berkas snapshot tidak ditemukan: {$path}");
        }

        $data = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        return array_map(
            fn (array $values) => array_combine($data['columns'], $values),
            $data['rows'],
        );
    }

    /**
     * Kolom ditulis sekali, tiap baris satu larik nilai per baris teks: berkas lebih kecil
     * dan perubahan antar ekspor mudah dibaca di git diff.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private static function write(string $name, array $rows): int
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
        $columns = $rows === [] ? [] : array_keys($rows[0]);

        $lines = array_map(fn (array $row) => '  '.json_encode(array_values($row), $flags), $rows);

        $json = "{\n\"columns\": ".json_encode($columns, $flags).",\n\"rows\": [\n"
            .implode(",\n", $lines)
            ."\n]\n}\n";

        file_put_contents(self::path($name), $json);

        return count($rows);
    }
}
