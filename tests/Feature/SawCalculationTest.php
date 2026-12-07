<?php

use App\Filament\Pages\SawCalculation as SawCalculationPage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SawCriteria;
use App\Models\User;
use App\Services\SawCalculationService;
use Database\Seeders\SawCriteriaSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

beforeEach(function () {
    seedMasterFixtures();
    $this->seed(SawCriteriaSeeder::class);
    $this->service = app(SawCalculationService::class);
});

function alternative(string $name, int $stock, int $minStock, int $demand, int $edDays, int $price)
{
    $m = makeMedicine(['name' => $name, 'min_stock' => $minStock]);
    $ro = makeReceiveOrder($m, $stock + $demand, today()->addDays($edDays)->toDateString(), 'B-'.$m->id);
    $ro->items()->update(['price' => $price]);
    app(\App\Services\StockMovementService::class)->recordReceipt($ro);
    if ($demand > 0) {
        $order = Order::create(['order_code' => 'ORD-SAW-'.$m->id, 'order_date' => today()->toDateString(), 'grand_total' => 0]);
        OrderItem::create(['order_id' => $order->id, 'medicine_id' => $m->id, 'medicine_name' => $m->name, 'qty' => $demand, 'price' => $price * 2]);
        app(\App\Services\StockMovementService::class)->recordSale($order);
    }

    return $m;
}

it('mereproduksi contoh 5 alternatif (calon Bab 3.4.4) sel per sel', function () {
    $a1 = alternative('A1 PARACETAMOL', 8, 20, 120, 450, 1800);
    $a2 = alternative('A2 AMOXICILLIN', 12, 20, 90, 450, 6500);
    $a3 = alternative('A3 SANGOBION', 45, 20, 25, 200, 12000);
    $a4 = alternative('A4 LANSOPRAZOLE', 30, 10, 60, 100, 30000);
    $a5 = alternative('A5 LIPITOR', 4, 6, 15, 800, 165000);

    $calc = sawRun($this->service, today()->subDays(29), today());
    $r = $calc->results->keyBy('medicine_id');

    expect((float) $r[$a1->id]->c1_raw)->toBe(0.40)->and($r[$a1->id]->c1_score)->toBe(1)
        ->and((float) $r[$a2->id]->c1_raw)->toBe(0.60)->and($r[$a2->id]->c1_score)->toBe(1)
        ->and((float) $r[$a3->id]->c1_raw)->toBe(2.25)->and($r[$a3->id]->c1_score)->toBe(3)
        ->and((float) $r[$a4->id]->c1_raw)->toBe(3.00)->and($r[$a4->id]->c1_score)->toBe(3)
        ->and((float) $r[$a5->id]->c1_raw)->toBe(0.67)->and($r[$a5->id]->c1_score)->toBe(1);

    expect($r[$a1->id]->c2_score)->toBe(5)->and($r[$a2->id]->c2_score)->toBe(4)
        ->and($r[$a3->id]->c2_score)->toBe(2)->and($r[$a4->id]->c2_score)->toBe(3)->and($r[$a5->id]->c2_score)->toBe(2);

    expect((int) $r[$a1->id]->c3_raw)->toBe(450)->and($r[$a1->id]->c3_score)->toBe(4)
        ->and($r[$a3->id]->c3_score)->toBe(3)->and($r[$a4->id]->c3_score)->toBe(2)->and($r[$a5->id]->c3_score)->toBe(5);

    expect((int) $r[$a1->id]->c4_raw)->toBe(1800)->and($r[$a1->id]->c4_score)->toBe(1)
        ->and($r[$a2->id]->c4_score)->toBe(2)->and($r[$a3->id]->c4_score)->toBe(3)
        ->and($r[$a4->id]->c4_score)->toBe(3)->and($r[$a5->id]->c4_score)->toBe(5);

    expect((float) $r[$a3->id]->c1_norm)->toBe(0.333333)
        ->and((float) $r[$a2->id]->c2_norm)->toBe(0.8)
        ->and((float) $r[$a3->id]->c3_norm)->toBe(0.666667)
        ->and((float) $r[$a5->id]->c4_norm)->toBe(0.2);

    expect((float) $r[$a1->id]->preference_value)->toBe(0.9)
        ->and((float) $r[$a2->id]->preference_value)->toBe(0.74)
        ->and((float) $r[$a3->id]->preference_value)->toBe(0.42)
        ->and((float) $r[$a4->id]->preference_value)->toBe(0.546667)
        ->and((float) $r[$a5->id]->preference_value)->toBe(0.54);

    expect($r[$a1->id]->rank)->toBe(1)->and($r[$a2->id]->rank)->toBe(2)
        ->and($r[$a4->id]->rank)->toBe(3)->and($r[$a5->id]->rank)->toBe(4)->and($r[$a3->id]->rank)->toBe(5)
        ->and($calc->total_alternatives)->toBe(5)
        ->and($calc->excluded_count)->toBe(0);

    expect($r[$a1->id]->c1_stock)->toBe(8)->and($r[$a1->id]->c1_min_stock)->toBe(20);
});

it('mengecualikan obat aktif tanpa riwayat kartu stok dan menghitungnya (K0)', function () {
    alternative('ADA LEDGER', 10, 20, 0, 300, 1000);
    makeMedicine(['name' => 'BARU TANPA LEDGER']);

    $calc = sawRun($this->service, today()->subDays(29), today());

    expect($calc->total_alternatives)->toBe(1)->and($calc->excluded_count)->toBe(1);
});

it('memberi C3 = 0 hari (skor 1) dan C4 dari HPP terakhir untuk obat yang stoknya habis (T2, K4)', function () {
    $m = alternative('HABIS', 0, 20, 30, 300, 5000);

    $calc = sawRun($this->service, today()->subDays(29), today());
    $row = $calc->results->firstWhere('medicine_id', $m->id);

    expect((int) $row->c3_raw)->toBe(0)->and($row->c3_score)->toBe(1)
        ->and((int) $row->c4_raw)->toBe(5000)->and($row->c4_score)->toBe(2)
        ->and((float) $row->c1_raw)->toBe(0.0)->and($row->c1_score)->toBe(1);
});

it('menolak perhitungan bila total bobot bukan 1,000 juga di jalur service/terjadwal (K7)', function () {
    alternative('X', 10, 20, 0, 300, 1000);
    SawCriteria::where('code', 'C4')->update(['weight' => 0.100]);

    expect(fn () => sawRun($this->service, today()->subDays(29), today()))
        ->toThrow(RuntimeException::class, '0.900');
});

it('menghitung pembagi hari sebagai bilangan bulat inklusif walau periode diberi jam (T5, K2)', function () {
    $m = alternative('PERIODE', 10, 20, 60, 300, 1000);

    $calc = sawRun($this->service,
        Carbon::today()->subDays(29)->startOfDay(),
        Carbon::today()->endOfDay(),
    );

    expect((int) $calc->results->firstWhere('medicine_id', $m->id)->c2_raw)->toBe(60);
});

it('memberi tingkat yang sama untuk Vi identik dan mengurutkan dalam tingkat oleh rasio C1 terkecil (K9)', function () {
    $a = alternative('SERI A', 18, 20, 5, 300, 1000);
    $b = alternative('SERI B', 4, 20, 5, 300, 1000);
    $c = alternative('SERI C', 10, 20, 5, 300, 1000);
    $d = alternative('BEDA', 60, 20, 5, 300, 1000);

    $calc = sawRun($this->service, today()->subDays(29), today());
    $rows = $calc->results->sortBy('sort_order')->values();

    expect($rows->pluck('medicine_id')->all())->toBe([$b->id, $c->id, $a->id, $d->id])
        ->and($rows->pluck('rank')->all())->toBe([1, 1, 1, 2])
        ->and($rows->pluck('sort_order')->all())->toBe([1, 2, 3, 4]);
});

it('memakai ulang hasil selama tidak ada perubahan data', function () {
    alternative('CACHE A', 10, 20, 30, 300, 1000);
    alternative('CACHE B', 40, 20, 5, 600, 8000);

    $pertama = $this->service->calculateCached(today()->subDays(29), today());

    $query = 0;
    DB::listen(function () use (&$query) {
        $query++;
    });
    $kedua = $this->service->calculateCached(today()->subDays(29), today());

    expect($query)->toBeLessThanOrEqual(5)
        ->and(array_column($kedua['rows'], 'preference_value'))
        ->toBe(array_column($pertama['rows'], 'preference_value'));
});

it('menghitung ulang setelah ada penjualan baru', function () {
    $m = alternative('CACHE JUAL', 100, 20, 0, 300, 1000);

    $sebelum = $this->service->calculateCached(today()->subDays(29), today());
    sellFrom($m, 60);
    $sesudah = $this->service->calculateCached(today()->subDays(29), today());

    $ambil = fn (array $hasil) => collect($hasil['rows'])->firstWhere('medicine_id', $m->id);

    expect((float) $ambil($sebelum)['c1_raw'])->toBe(5.0)
        ->and((float) $ambil($sesudah)['c1_raw'])->toBe(2.0)
        ->and((int) $ambil($sesudah)['c2_raw'])->toBe(60);
});

it('menghitung ulang setelah bobot kriteria diubah', function () {
    alternative('CACHE BOBOT A', 10, 20, 30, 300, 1000);
    alternative('CACHE BOBOT B', 80, 20, 5, 900, 90000);

    $sebelum = $this->service->calculateCached(today()->subDays(29), today());

    SawCriteria::where('code', 'C1')->update(['weight' => 0.500]);
    SawCriteria::where('code', 'C2')->update(['weight' => 0.100]);

    $sesudah = $this->service->calculateCached(today()->subDays(29), today());

    expect(array_column($sesudah['rows'], 'preference_value'))
        ->not->toBe(array_column($sebelum['rows'], 'preference_value'));
});

it('memisahkan hasil antar periode', function () {
    $m = alternative('CACHE PERIODE', 50, 20, 30, 300, 1000);

    $tigaPuluhHari = $this->service->calculateCached(today()->subDays(29), today());
    $satuHari = $this->service->calculateCached(today(), today());

    $ambil = fn (array $hasil) => collect($hasil['rows'])->firstWhere('medicine_id', $m->id);

    expect((int) $ambil($tigaPuluhHari)['c2_raw'])->toBe(30)
        ->and((int) $ambil($satuHari)['c2_raw'])->toBe(900);
});

it('menyaring tabel ranking lewat kotak pencarian, cocok di kode maupun nama', function () {
    Gate::before(fn () => true);
    $this->actingAs(User::factory()->create());

    $a = alternative('CARI PARACETAMOL', 10, 20, 5, 300, 1000);
    $b = alternative('CARI AMOXICILLIN', 10, 20, 5, 300, 1000);

    $jumlah = fn ($page) => $page->instance()->getTableRecords()->count();

    $page = Livewire::test(SawCalculationPage::class);

    $page->searchTable('paracetamol')->assertSee('CARI PARACETAMOL')->assertDontSee('CARI AMOXICILLIN');
    expect($jumlah($page))->toBe(1);

    $page->searchTable($b->code)->assertSee('CARI AMOXICILLIN');
    expect($jumlah($page))->toBe(1);

    $page->searchTable('tidak ada obat begini');
    expect($jumlah($page))->toBe(0);
});

it('mengurutkan tabel ranking menurut kolom yang diklik', function () {
    Gate::before(fn () => true);
    $this->actingAs(User::factory()->create());

    alternative('SORT HPP MURAH', 10, 20, 5, 300, 1000);
    alternative('SORT HPP MAHAL', 10, 20, 5, 300, 100000);

    $page = Livewire::test(SawCalculationPage::class);

    $page->sortTable('c4_raw', 'asc')->assertSeeInOrder(['SORT HPP MURAH', 'SORT HPP MAHAL']);
    $page->sortTable('c4_raw', 'desc')->assertSeeInOrder(['SORT HPP MAHAL', 'SORT HPP MURAH']);
});
