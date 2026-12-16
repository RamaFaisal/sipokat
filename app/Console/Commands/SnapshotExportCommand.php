<?php

namespace App\Console\Commands;

use App\Support\RiwayatSnapshot;
use Illuminate\Console\Command;

class SnapshotExportCommand extends Command
{
    protected $signature = 'sipokat:snapshot:export';

    protected $description = 'Salin data apotek (master + seluruh transaksi) ke database/seeders/data/snapshot untuk RiwayatSnapshotSeeder.';

    public function handle(): int
    {
        $counts = RiwayatSnapshot::export();

        $this->table(['Berkas', 'Baris'], collect($counts)->map(fn ($count, $name) => [$name, $count])->values()->all());
        $this->info('Snapshot tersimpan di '.RiwayatSnapshot::directory());

        return self::SUCCESS;
    }
}
