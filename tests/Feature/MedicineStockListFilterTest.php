<?php

use App\Filament\Resources\MedicineStocks\Pages\ListMedicineStocks;
use App\Models\ReceiveOrder;
use App\Models\ReceiveOrderItem;
use App\Models\User;
use App\Services\StockMovementService;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

beforeEach(function () {
    seedMasterFixtures();
    Gate::before(fn () => true);
    $this->actingAs(User::factory()->create());
});

it('menerapkan filter periode tanpa tombol dan menyembunyikan tombol terapkan', function () {
    $obat = makeMedicine(['min_stock' => 10]);
    $movement = app(StockMovementService::class);

    $tanggalTerima = today()->subMonths(2)->startOfMonth()->addDays(5);

    $ro = ReceiveOrder::create([
        'receive_order_number' => 'RO-FILTER-0001',
        'supplier_id' => test()->supplier->id,
        'invoice_number' => 'INV-FILTER-0001',
        'receive_date' => $tanggalTerima->toDateString(),
    ]);
    ReceiveOrderItem::create([
        'receive_order_id' => $ro->id,
        'medicine_id' => $obat->id,
        'medicine_name' => $obat->name,
        'pack_unit_id' => $obat->unit_id,
        'pack_size' => 1,
        'pack_qty' => 100,
        'qty' => 100,
        'price' => FIXTURE_PURCHASE_PRICE,
        'batch_number' => 'B-FILTER',
        'expired_date' => today()->addYear()->startOfMonth()->toDateString(),
    ]);
    $movement->recordReceipt($ro);

    $page = Livewire::test(ListMedicineStocks::class);
    $baris = fn () => $page->instance()->getTableRecords()->firstWhere('id', $obat->id);

    expect((int) $baris()->init_stock)->toBe(100);

    $page->set('tableFilters.period.year', $tanggalTerima->year)
        ->set('tableFilters.period.month', $tanggalTerima->month);

    expect((int) $baris()->init_stock)->toBe(0)
        ->and((int) $baris()->current_stock)->toBe(100);

    expect($page->instance()->getTable()->hasDeferredFilters())->toBeFalse();
});
