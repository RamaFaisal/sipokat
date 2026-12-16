<?php

use App\Models\Medicine;
use App\Models\MedicineStockOpname;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\ReceiveOrder;
use Database\Seeders\FakturNpmSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\MedicineDataSeeder;
use Database\Seeders\PbfJatengSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SawCriteriaSeeder;
use Database\Seeders\SimulasiPenjualanSeeder;
use Database\Seeders\TransaksiHarianSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(UserSeeder::class);
    $this->seed(MasterDataSeeder::class);
    $this->seed(PbfJatengSeeder::class);
    $this->seed(SawCriteriaSeeder::class);
    $this->seed(MedicineDataSeeder::class);
    $this->seed(FakturNpmSeeder::class);
    $this->seed(SimulasiPenjualanSeeder::class);

    $this->lastBefore = Carbon::parse(Order::max('order_date'));
    Carbon::setTestNow(Carbon::today()->addDays(40)->setTime(21, 30));
});

afterEach(fn () => Carbon::setTestNow());

it('mengisi transaksi dari sehari setelah transaksi terakhir sampai hari ini', function () {
    $this->seed(TransaksiHarianSeeder::class);

    $newOrders = Order::whereDate('order_date', '>', $this->lastBefore->toDateString());

    expect($newOrders->count())->toBeGreaterThan(300)
        ->and(Carbon::parse(Order::max('order_date'))->isSameDay(Carbon::today()))->toBeTrue()
        ->and(PurchaseOrder::count())->toBeGreaterThan(0)
        ->and(ReceiveOrder::whereNotNull('purchase_order_id')->count())->toBeGreaterThan(0)
        ->and(MedicineStockOpname::count())->toBeGreaterThan(0);

    $multiItem = DB::table('order_items')->select('order_id')->groupBy('order_id')->havingRaw('COUNT(*) > 1')->get()->count();
    expect($multiItem)->toBeGreaterThan(0);
});

it('menjaga stok tidak minus, harga jual di atas HPP, dan status PO sesuai penerimaan', function () {
    $this->seed(TransaksiHarianSeeder::class);

    $stockCard = app(App\Services\StockCardService::class);
    foreach (Medicine::all() as $medicine) {
        expect($stockCard->physicalStock($medicine->id))->toBeGreaterThanOrEqual(0);
    }

    $belowHpp = DB::table('order_items')
        ->join('medicine_stocks', fn ($j) => $j->on('medicine_stocks.order_id', '=', 'order_items.order_id')
            ->on('medicine_stocks.medicine_id', '=', 'order_items.medicine_id'))
        ->whereColumn('order_items.price', '<', 'medicine_stocks.hpp')
        ->where('order_items.order_id', '>', Order::whereDate('order_date', '<=', $this->lastBefore->toDateString())->max('id'))
        ->count();
    expect($belowHpp)->toBe(0);

    PurchaseOrder::with('items')->get()->each(function (PurchaseOrder $po) {
        $status = $po->status_receive_order;
        $po->refreshReceiveStatus();
        expect($po->status_receive_order)->toBe($status);
    });
});

it('mencatat dokumen dengan jam transaksinya dan oleh petugas, bukan admin', function () {
    $this->seed(TransaksiHarianSeeder::class);

    $order = Order::whereDate('order_date', '>', $this->lastBefore->toDateString())->first();

    expect($order->created_at->toDateString())->toBe($order->order_date->toDateString())
        ->and((int) $order->created_at->format('H'))->toBeGreaterThanOrEqual(8)
        ->and(App\Models\User::find($order->created_by)->hasRole(RoleSeeder::PETUGAS))->toBeTrue();
});

it('tidak menulis teks berbau data uji', function () {
    $this->seed(TransaksiHarianSeeder::class);

    $texts = collect()
        ->merge(ReceiveOrder::pluck('invoice_number'))
        ->merge(DB::table('receive_order_items')->pluck('batch_number'))
        ->merge(DB::table('orders')->pluck('note'))
        ->merge(DB::table('medicine_stock_opname_items')->pluck('note'))
        ->merge(DB::table('medicine_stocks')->pluck('description'))
        ->filter();

    expect($texts->filter(fn ($t) => preg_match('/test|dummy|demo|contoh|simulasi|sample/i', $t)))->toBeEmpty();
});

it('idempoten: dijalankan ulang di hari yang sama tidak menambah transaksi', function () {
    $this->seed(TransaksiHarianSeeder::class);
    $orders = Order::count();
    $ros = ReceiveOrder::count();

    $this->seed(TransaksiHarianSeeder::class);

    expect(Order::count())->toBe($orders)
        ->and(ReceiveOrder::count())->toBe($ros);
});
