<?php

use App\Models\Medicine;
use App\Models\MedicineStock;
use App\Models\Order;
use App\Models\User;
use App\Services\StockCardService;
use App\Services\StockMovementService;
use App\Support\RiwayatSnapshot;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RiwayatSnapshotSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

afterEach(fn () => Carbon::setTestNow());

function snapshotCount(string $table): int
{
    return count(RiwayatSnapshot::read($table));
}

it('memuat seluruh tabel snapshot dengan jumlah baris dan ID asli', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RiwayatSnapshotSeeder::class);

    foreach (RiwayatSnapshot::TABLES as $table) {
        expect(DB::table($table)->count())->toBe(snapshotCount($table), $table);
    }

    $first = RiwayatSnapshot::read('orders')[0];
    expect(DB::table('orders')->where('id', $first['id'])->value('order_code'))->toBe($first['order_code']);
});

it('memulihkan peran user lewat nama peran, password bawaan, dan pengaturan', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RiwayatSnapshotSeeder::class);

    foreach (RiwayatSnapshot::read(RiwayatSnapshot::ROLES_FILE) as $row) {
        expect(User::find($row['model_id'])->hasRole($row['role']))->toBeTrue();
    }

    expect(Hash::check('password', User::where('email', 'admin@sipokat.com')->value('password')))->toBeTrue();

    foreach (RiwayatSnapshot::read(RiwayatSnapshot::SETTINGS_FILE) as $row) {
        expect(DB::table('settings')->where('group', $row['group'])->where('name', $row['name'])->value('payload'))
            ->toBe($row['payload']);
    }
});

it('menghasilkan kartu stok yang konsisten: stok tidak minus dan HPP sama dengan hasil replay', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RiwayatSnapshotSeeder::class);

    $stockCard = app(StockCardService::class);
    $before = MedicineStock::query()->orderBy('id')->pluck('hpp_avg', 'id')->all();

    foreach (Medicine::withTrashed()->pluck('id') as $medicineId) {
        expect($stockCard->physicalStock($medicineId))->toBeGreaterThanOrEqual(0)
            ->and($stockCard->availableStock($medicineId))->toBeGreaterThanOrEqual(0);

        app(StockMovementService::class)->replayHpp($medicineId);
    }

    expect(MedicineStock::query()->orderBy('id')->pluck('hpp_avg', 'id')->all())->toBe($before);
});

it('idempoten: dijalankan ulang tidak menggandakan data', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RiwayatSnapshotSeeder::class);
    $this->seed(RiwayatSnapshotSeeder::class);

    expect(DB::table('orders')->count())->toBe(snapshotCount('orders'))
        ->and(DB::table('medicines')->count())->toBe(snapshotCount('medicines'));
});

it('DatabaseSeeder memuat riwayat snapshot lalu menambah penjualan baru sampai hari ini', function () {
    $lastDate = collect(RiwayatSnapshot::read('orders'))->max('order_date');
    Carbon::setTestNow(Carbon::parse($lastDate)->addDays(2)->setTime(21, 0));

    $this->seed(DatabaseSeeder::class);

    $snapshotIds = collect(RiwayatSnapshot::read('orders'))->pluck('id');
    $newOrders = Order::query()->whereNotIn('id', $snapshotIds);

    expect(Order::withTrashed()->whereIn('id', $snapshotIds)->count())->toBe($snapshotIds->count())
        ->and($newOrders->count())->toBeGreaterThan(0)
        ->and(substr((string) $newOrders->min('order_date'), 0, 10))->toBe(Carbon::parse($lastDate)->addDay()->toDateString())
        ->and(Order::max('order_date'))->toStartWith(Carbon::today()->toDateString());
});
