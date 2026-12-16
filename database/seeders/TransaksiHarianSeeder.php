<?php

namespace Database\Seeders;

use App\Filament\Forms\PackLine;
use App\Filament\Resources\MedicineStockOpnames\Schemas\MedicineStockOpnameForm;
use App\Filament\Resources\Orders\Schemas\OrderForm;
use App\Filament\Resources\PurchaseOrders\Schemas\PurchaseOrderForm;
use App\Models\Medicine;
use App\Models\MedicineStock;
use App\Models\MedicineStockOpname;
use App\Models\MedicineStockOpnameItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PurchaseOrder;
use App\Models\ReceiveOrder;
use App\Models\ReceiveOrderItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockCardService;
use App\Services\StockMovementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransaksiHarianSeeder extends Seeder
{
    private const MARKUP = 1.25;

    private const BASE_RECEIPTS = 16;

    private const DAY_FACTOR = [0 => 0.7, 1 => 1.2, 2 => 1.0, 3 => 0.95, 4 => 1.0, 5 => 1.05, 6 => 1.15];

    private const ITEMS_PER_RECEIPT = [1 => 55, 2 => 28, 3 => 12, 4 => 5];

    private const PBF_PRICE_FACTOR = [
        'NPM' => 1.00, 'EPM' => 1.02, 'AMS' => 0.99, 'KF' => 1.03,
        'PV' => 0.98, 'MPI' => 1.01, 'FAN' => 0.97, 'SBS' => 1.00,
    ];

    private const LEAD_DAYS = ['NPM' => [1, 1], 'FAN' => [1, 2], 'SBS' => [2, 3]];

    private const PETUGAS_PAGI = ['sitirahmawati@sipokat.com', 'agusprasetyo@sipokat.com'];

    private const PETUGAS_SORE = ['rinakurniawati@sipokat.com', 'fajarnugroho@sipokat.com'];

    private const SHIFT_CHANGE = '14:30';

    private const SHORT_DELIVERY_CHANCE = 8;

    private const BATCH_REUSE_CHANCE = 35;

    private const PRICE_DRIFT_CHANCE = 12;

    private const STALE_PO_DAYS = 14;

    private const COMPANION_FACTOR = 1.5;

    private array $medicines = [];

    private array $weights = [];

    private array $supplierOf = [];

    private array $suppliers = [];

    private array $basePackPrice = [];

    private array $sellPrice = [];

    private array $sold = [];

    private array $onOrder = [];

    private array $earlierOrders = [];

    private array $lastBatch = [];

    private array $invoiceSeq = [];

    private array $deliveries = [];

    private array $pagi = [];

    private array $sore = [];

    private ?User $admin = null;

    private array $count = ['orders' => 0, 'lines' => 0, 'po' => 0, 'ro' => 0, 'opname' => 0];

    public function __construct(
        private StockMovementService $movement,
        private StockCardService $stockCard,
    ) {}

    public function run(): void
    {
        $previousNow = Carbon::getTestNow();
        $realNow = Carbon::now();
        $start = $this->startDate();
        $end = $realNow->copy()->startOfDay();

        if ($start === null || $start->gt($end)) {
            $this->command?->info('TransaksiHarianSeeder: transaksi sudah sampai hari ini, dilewati.');

            return;
        }

        mt_srand((int) $start->format('Ymd'));

        if (! $this->prepare($start)) {
            return;
        }

        try {
            for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
                $cutoff = $day->isSameDay($realNow) ? $realNow : null;

                $this->deliver($day, $cutoff);
                $this->restock($day, $cutoff);
                $this->sell($day, $cutoff);
                $this->opname($day, $cutoff);
            }
        } finally {
            Carbon::setTestNow($previousNow);
            Auth::guard('web')->forgetUser();
        }

        $this->movement->refreshStockStatus(array_keys($this->medicines));

        $this->command?->info(sprintf(
            'TransaksiHarianSeeder: %s s.d. %s, %d penjualan (%d baris), %d PO, %d penerimaan, %d opname.',
            $start->toDateString(), $end->toDateString(),
            $this->count['orders'], $this->count['lines'], $this->count['po'], $this->count['ro'], $this->count['opname'],
        ));
    }

    private function startDate(): ?Carbon
    {
        $last = collect([
            Order::max('order_date'),
            ReceiveOrder::max('receive_date'),
            PurchaseOrder::max('po_date'),
            MedicineStockOpname::max('opname_date'),
        ])->filter()->map(fn ($d) => Carbon::parse($d))->max();

        return $last?->copy()->startOfDay()->addDay();
    }

    private function prepare(Carbon $start): bool
    {
        $codes = array_keys(self::PBF_PRICE_FACTOR);
        $this->suppliers = Supplier::whereIn('code', $codes)->where('status', 'active')->get()->keyBy('code')->all();
        $codes = array_values(array_filter($codes, fn ($c) => isset($this->suppliers[$c])));

        $medicines = Medicine::with(['unit', 'category'])->where('status', 'active')->orderBy('code')->get();
        if ($medicines->isEmpty() || $codes === []) {
            $this->command?->warn('TransaksiHarianSeeder: obat atau PBF belum ada, dilewati.');

            return false;
        }

        $this->admin = User::role(RoleSeeder::ADMIN)->orderBy('id')->first() ?? User::orderBy('id')->first();
        $petugas = User::role(RoleSeeder::PETUGAS)->orderBy('id')->get()->keyBy('email');
        $fallback = $petugas->first() ?? $this->admin;
        $this->pagi = array_values(array_filter(array_map(fn ($e) => $petugas->get($e), self::PETUGAS_PAGI))) ?: [$fallback];
        $this->sore = array_values(array_filter(array_map(fn ($e) => $petugas->get($e), self::PETUGAS_SORE))) ?: $this->pagi;

        $history = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->selectRaw('order_items.medicine_id, SUM(order_items.qty) as total')
            ->groupBy('order_items.medicine_id')
            ->pluck('total', 'medicine_id');

        $recent = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.order_date', '>=', $start->copy()->subDays(30)->toDateString())
            ->selectRaw('order_items.medicine_id, orders.order_date, SUM(order_items.qty) as total')
            ->groupBy('order_items.medicine_id', 'orders.order_date')
            ->get();
        foreach ($recent as $row) {
            $this->sold[$row->medicine_id][Carbon::parse($row->order_date)->toDateString()] = (int) $row->total;
        }

        $lastSell = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->orderBy('orders.order_date')->orderBy('order_items.id')
            ->get(['order_items.medicine_id', 'order_items.price']);
        foreach ($lastSell as $row) {
            $this->sellPrice[$row->medicine_id] = (int) $row->price;
        }

        $i = 0;
        foreach ($medicines as $m) {
            $this->medicines[$m->id] = $m;
            $typical = $this->typicalQty($m);
            $weight = max(0.5, min(40, ((float) ($history[$m->id] ?? 0)) / max(1, $typical) / 4));
            if ($m->category?->name === 'Obat Bebas') {
                $weight *= 1.5;
            }
            $this->weights[$m->id] = $weight;
            $this->supplierOf[$m->id] = $codes[$i++ % count($codes)];

            $lastItem = ReceiveOrderItem::where('medicine_id', $m->id)->orderByDesc('id')->first();
            $packSize = max(1, (int) $m->pack_size);
            $base = $lastItem
                ? (float) ($lastItem->pack_price ?? $lastItem->price * max(1, (int) $lastItem->pack_size)) / max(1, (int) $lastItem->pack_size) * $packSize
                : (float) ($this->stockCard->currentHpp($m->id) ?? 0) * $packSize;
            if ($base > 0) {
                $this->basePackPrice[$m->id] = $base;
            }

            $layer = MedicineStock::layers()->where('medicine_id', $m->id)->whereNotNull('batch_number')
                ->whereNotNull('expired_date')->orderByDesc('date')->orderByDesc('id')->first();
            if ($layer) {
                $this->lastBatch[$m->id] = [$layer->batch_number, Carbon::parse($layer->expired_date)];
            }
        }

        foreach (PurchaseOrder::whereIn('status_receive_order', [PurchaseOrder::STATUS_PENDING, PurchaseOrder::STATUS_PARTIAL])->get() as $po) {
            foreach ($po->remainingByMedicine() as $medicineId => $left) {
                if ($left > 0) {
                    $this->earlierOrders[$medicineId][] = [$po->po_date->copy()->startOfDay(), (int) $left];
                }
            }
        }

        $this->invoiceSeq['NPM'] = $this->lastSequence('NPM', '/^(\d+)\/NPM\//') ?? 2030;
        $this->invoiceSeq['PV'] = $this->lastSequence('PV', '/^(\d+)\/PV\//') ?? 12500;
        foreach (array_keys(self::PBF_PRICE_FACTOR) as $code) {
            $this->invoiceSeq[$code] ??= mt_rand(1200, 8800);
        }

        return true;
    }

    private function lastSequence(string $code, string $pattern): ?int
    {
        $supplier = $this->suppliers[$code] ?? null;
        if (! $supplier) {
            return null;
        }

        $max = null;
        foreach (ReceiveOrder::withTrashed()->where('supplier_id', $supplier->id)->pluck('invoice_number') as $no) {
            if (preg_match($pattern, (string) $no, $m)) {
                $max = max($max ?? 0, (int) $m[1]);
            }
        }

        return $max;
    }

    private function deliver(Carbon $day, ?Carbon $cutoff): void
    {
        $due = array_filter($this->deliveries, fn ($d) => $d['date']->isSameDay($day));
        if ($due === []) {
            return;
        }

        $times = $this->times(count($due), '10:00', '13:00', $day);
        foreach (array_values($due) as $i => $delivery) {
            $at = $times[$i];
            if ($cutoff && $at->gt($cutoff)) {
                continue;
            }
            unset($this->deliveries[$delivery['key']]);
            $this->receive($delivery['po'], $delivery['lines'], $at);
        }
    }

    private function receive(PurchaseOrder $po, array $lines, Carbon $at): void
    {
        $code = $po->supplier->code;
        $delivered = [];
        $short = [];

        foreach ($lines as $medicineId => $packQty) {
            $got = $packQty;
            if ($packQty > 1 && mt_rand(1, 100) <= self::SHORT_DELIVERY_CHANCE) {
                $got = (int) floor($packQty * mt_rand(40, 70) / 100);
            }
            if ($got > 0) {
                $delivered[$medicineId] = $got;
            }
            if ($got < $packQty) {
                $short[$medicineId] = $packQty - $got;
            }
        }

        if ($delivered === []) {
            $this->schedule($po, $short, $at->copy()->addDays(mt_rand(5, 8)));

            return;
        }

        $user = $this->shiftUser($at);
        $this->as($user, $at, function () use ($po, $delivered, $at, $code, $user) {
            $ro = ReceiveOrder::create([
                'receive_order_number' => ReceiveOrder::nextNumber($at),
                'invoice_number' => $this->nextInvoice($code, $at),
                'purchase_order_id' => $po->id,
                'supplier_id' => $po->supplier_id,
                'receive_date' => $at->toDateString(),
                'received_by' => $user->id,
            ]);

            $items = $po->items()->get()->keyBy('medicine_id');
            foreach ($delivered as $medicineId => $packQty) {
                $poItem = $items[$medicineId];
                $packSize = max(1, (int) $poItem->pack_size);
                $packPrice = (float) ($poItem->pack_price ?? $poItem->price * $packSize);
                [$qty, $price] = PackLine::convert($packQty, $packSize, $packPrice);
                [$batch, $ed] = $this->batchFor($this->medicines[$medicineId], $at);

                ReceiveOrderItem::create([
                    'receive_order_id' => $ro->id,
                    'medicine_id' => $medicineId,
                    'medicine_name' => $this->medicines[$medicineId]->name,
                    'pack_unit_id' => $poItem->pack_unit_id,
                    'pack_size' => $packSize,
                    'pack_qty' => $packQty,
                    'qty' => $qty,
                    'price' => $price,
                    'pack_price' => $packPrice,
                    'batch_number' => $batch,
                    'expired_date' => $ed->toDateString(),
                ]);
                $this->onOrder[$medicineId] = max(0, ($this->onOrder[$medicineId] ?? 0) - $qty);
            }

            $this->movement->refreshStockStatus($this->movement->recordReceipt($ro));
            $po->refreshReceiveStatus();
        });
        $this->count['ro']++;

        if ($short !== []) {
            $this->schedule($po, $short, $at->copy()->addDays(mt_rand(5, 8)));
        }
    }

    private function restock(Carbon $day, ?Carbon $cutoff): void
    {
        if ($day->dayOfWeek === Carbon::SUNDAY) {
            return;
        }

        $at = $day->copy()->setTimeFromTimeString('09:00')->addMinutes(mt_rand(0, 50));
        if ($cutoff && $at->gt($cutoff)) {
            return;
        }

        Carbon::setTestNow($at);
        $urgent = [];
        $companions = [];
        foreach ($this->medicines as $id => $m) {
            if (! isset($this->basePackPrice[$id])) {
                continue;
            }
            $available = $this->stockCard->availableStock($id);
            $incoming = $this->incoming($id, $day);
            $min = (int) $m->min_stock;
            if ($available + $incoming >= $min * self::COMPANION_FACTOR) {
                continue;
            }

            $packSize = max(1, (int) $m->pack_size);
            $target = max(2 * $min, (int) ceil($this->dailyDemand($id, $day) * 30));
            $packQty = max(1, (int) ceil(($target - $available - $incoming) / $packSize));
            $code = $this->supplierOf[$id];
            if ($available + $incoming < $min) {
                $urgent[$code][$id] = $packQty;
            } else {
                $companions[$code][$id] = $packQty;
            }
        }

        $bySupplier = [];
        foreach ($urgent as $code => $lines) {
            $bySupplier[$code] = $lines + ($companions[$code] ?? []);
        }

        foreach ($bySupplier as $code => $lines) {
            $this->order($this->suppliers[$code], $lines, $at);
            $at = $at->copy()->addMinutes(mt_rand(3, 12));
        }
    }

    private function order(Supplier $supplier, array $lines, Carbon $at): void
    {
        $po = null;
        $this->as($this->admin, $at, function () use ($supplier, $lines, $at, &$po) {
            $po = PurchaseOrder::create([
                'po_number' => PurchaseOrderForm::generatePONumber($at),
                'supplier_id' => $supplier->id,
                'po_date' => $at->toDateString(),
                'status_receive_order' => PurchaseOrder::STATUS_PENDING,
                'created_by' => $this->admin?->id,
            ]);

            foreach ($lines as $id => $packQty) {
                $m = $this->medicines[$id];
                $packSize = max(1, (int) $m->pack_size);
                $packPrice = $this->packPrice($id, $supplier->code);

                $po->items()->create([
                    'medicine_id' => $id,
                    'pack_unit_id' => $m->pack_unit_id ?? $m->unit_id,
                    'pack_size' => $packSize,
                    'pack_qty' => $packQty,
                    'qty' => $packQty * $packSize,
                    'price' => round($packPrice / $packSize, 2),
                    'pack_price' => $packPrice,
                ]);
                $this->onOrder[$id] = ($this->onOrder[$id] ?? 0) + $packQty * $packSize;
            }
        });
        $this->count['po']++;

        [$min, $max] = self::LEAD_DAYS[$supplier->code] ?? [1, 3];
        $this->schedule($po, $lines, $at->copy()->addDays(mt_rand($min, $max)));
    }

    private function schedule(PurchaseOrder $po, array $lines, Carbon $date): void
    {
        $date = $date->copy()->startOfDay();
        if ($date->dayOfWeek === Carbon::SUNDAY) {
            $date->addDay();
        }
        $key = $po->id.'-'.$date->toDateString().'-'.count($this->deliveries);
        $this->deliveries[$key] = ['key' => $key, 'po' => $po, 'lines' => $lines, 'date' => $date];
    }

    private function sell(Carbon $day, ?Carbon $cutoff): void
    {
        $receipts = (int) round(self::BASE_RECEIPTS * self::DAY_FACTOR[$day->dayOfWeek] * mt_rand(85, 115) / 100);

        foreach ($this->times($receipts, '08:00', '20:50', $day) as $at) {
            if ($cutoff && $at->gt($cutoff)) {
                break;
            }

            Carbon::setTestNow($at);
            $lines = [];
            $wanted = $this->pick(self::ITEMS_PER_RECEIPT);
            $tries = 0;
            while (count($lines) < $wanted && $tries++ < $wanted * 4) {
                $id = $this->pick($this->weights);
                if (isset($lines[$id])) {
                    continue;
                }
                $qty = min($this->qtyFor($this->medicines[$id]), $this->stockCard->availableStock($id));
                $hpp = $this->stockCard->currentHpp($id);
                if ($qty <= 0 || $hpp === null) {
                    continue;
                }
                $lines[$id] = [$qty, $this->priceFor($id, $hpp)];
            }

            if ($lines === []) {
                continue;
            }

            $user = $this->shiftUser($at);
            $this->as($user, $at, function () use ($lines, $at, $user) {
                $order = Order::create([
                    'order_code' => OrderForm::generateOrderCode($at),
                    'order_date' => $at->toDateString(),
                    'grand_total' => array_sum(array_map(fn ($l) => $l[0] * $l[1], $lines)),
                    'created_by' => $user->id,
                ]);
                foreach ($lines as $id => [$qty, $price]) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'medicine_id' => $id,
                        'medicine_name' => $this->medicines[$id]->name,
                        'qty' => $qty,
                        'price' => $price,
                    ]);
                    $this->sold[$id][$at->toDateString()] = ($this->sold[$id][$at->toDateString()] ?? 0) + $qty;
                }
                $this->movement->refreshStockStatus($this->movement->recordSale($order));
            });
            $this->count['orders']++;
            $this->count['lines'] += count($lines);
        }
    }

    private function opname(Carbon $day, ?Carbon $cutoff): void
    {
        $date = $day->copy()->endOfMonth()->startOfDay();
        if ($date->dayOfWeek === Carbon::SUNDAY) {
            $date->subDay();
        }
        if (! $day->isSameDay($date)) {
            return;
        }

        $at = $day->copy()->setTimeFromTimeString('19:15')->addMinutes(mt_rand(0, 40));
        if ($cutoff && $at->gt($cutoff)) {
            return;
        }

        Carbon::setTestNow($at);
        $items = [];
        $candidates = [];
        foreach (array_keys($this->medicines) as $id) {
            foreach ($this->stockCard->layers($id) as $layer) {
                if ($layer->remaining <= 0) {
                    continue;
                }
                if ($layer->isExpired()) {
                    $items[] = [$id, $layer->id, (int) $layer->remaining, 'C', 'Kedaluwarsa dimusnahkan'];
                } elseif ($layer->remaining >= 10) {
                    $candidates[] = [$id, $layer];
                }
            }
        }

        shuffle($candidates);
        $used = [];
        foreach ($candidates as [$id, $layer]) {
            if (count($used) >= mt_rand(4, 7)) {
                break;
            }
            if (isset($used[$id])) {
                continue;
            }
            $used[$id] = true;
            $items[] = mt_rand(1, 100) <= 75
                ? [$id, $layer->id, mt_rand(1, 3), 'C', mt_rand(0, 1) ? 'Rusak' : 'Salah hitung sebelumnya']
                : [$id, $layer->id, mt_rand(1, 2), 'D', 'Ditemukan saat hitung fisik'];
        }

        if ($items === []) {
            return;
        }

        $user = $this->shiftUser($at);
        $this->as($user, $at, function () use ($items, $at, $user) {
            $opname = MedicineStockOpname::create([
                'opname_number' => MedicineStockOpnameForm::nextNumber(),
                'opname_date' => $at->toDateString(),
                'status' => 'in_stock',
                'created_by' => $user->id,
            ]);
            foreach ($items as [$id, $layerId, $qty, $type, $note]) {
                MedicineStockOpnameItem::create([
                    'medicine_stock_opname_id' => $opname->id,
                    'medicine_id' => $id,
                    'layer_stock_id' => $layerId,
                    'qty' => $qty,
                    'type_account' => $type,
                    'hpp' => $this->stockCard->currentHpp($id) ?? 0,
                    'note' => $note,
                ]);
            }
            $this->movement->refreshStockStatus($this->movement->recordOpname($opname));
        });
        $this->count['opname']++;
    }

    private function as(?User $user, Carbon $at, callable $work): void
    {
        Carbon::setTestNow($at);
        if ($user) {
            Auth::guard('web')->setUser($user);
        }
        DB::transaction($work);
    }

    private function shiftUser(Carbon $at): User
    {
        $pool = $at->format('H:i') < self::SHIFT_CHANGE ? $this->pagi : $this->sore;

        return $pool[$at->dayOfYear % count($pool)];
    }

    private function times(int $n, string $from, string $to, Carbon $day): array
    {
        $start = $day->copy()->setTimeFromTimeString($from);
        $span = max(1, $start->diffInMinutes($day->copy()->setTimeFromTimeString($to)));
        $times = [];
        for ($i = 0; $i < $n; $i++) {
            $times[] = $start->copy()->addMinutes(mt_rand(0, (int) $span))->addSeconds(mt_rand(0, 59));
        }
        usort($times, fn ($a, $b) => $a <=> $b);

        return $times;
    }

    private function pick(array $weights): int
    {
        $total = array_sum($weights);
        $r = mt_rand() / mt_getrandmax() * $total;
        foreach ($weights as $key => $w) {
            $r -= $w;
            if ($r <= 0) {
                return (int) $key;
            }
        }

        return (int) array_key_last($weights);
    }

    private function qtyFor(Medicine $m): int
    {
        $keras = $m->category?->name === 'Obat Keras';

        return $this->pick(match ($m->unit?->name) {
            'Tablet', 'Kaplet', 'Kapsul' => $keras
                ? [5 => 8, 6 => 8, 10 => 30, 15 => 12, 20 => 15, 30 => 17, 60 => 5, 90 => 5]
                : [2 => 10, 4 => 25, 5 => 10, 6 => 10, 10 => 35, 20 => 10],
            'Strip' => [1 => 70, 2 => 22, 3 => 8],
            'Vial', 'Ampul' => [1 => 50, 2 => 30, 3 => 20],
            'Pasang' => [1 => 40, 2 => 30, 5 => 20, 10 => 10],
            'Sachet' => [1 => 40, 2 => 30, 3 => 15, 5 => 15],
            default => [1 => 85, 2 => 15],
        });
    }

    private function typicalQty(Medicine $m): int
    {
        return match ($m->unit?->name) {
            'Tablet', 'Kaplet', 'Kapsul' => 15,
            'Pasang' => 3,
            'Sachet', 'Vial', 'Ampul' => 2,
            default => 1,
        };
    }

    private function priceFor(int $id, int $hpp): int
    {
        $price = $this->sellPrice[$id] ?? 0;
        if ($price < $hpp) {
            $price = (int) (ceil($hpp * self::MARKUP / 100) * 100);
            $this->sellPrice[$id] = $price;
        }

        return $price;
    }

    private function packPrice(int $id, string $code): float
    {
        if (mt_rand(1, 100) <= self::PRICE_DRIFT_CHANCE) {
            $this->basePackPrice[$id] *= 1 + (mt_rand(0, 1) ? 1 : -1) * mt_rand(1, 4) / 100;
        }
        $price = $this->basePackPrice[$id] * (self::PBF_PRICE_FACTOR[$code] ?? 1);
        $step = $price >= 1000 ? 100 : 10;

        return (float) max($step, round($price / $step) * $step);
    }

    private function incoming(int $id, Carbon $day): int
    {
        $limit = $day->copy()->subDays(self::STALE_PO_DAYS);
        $earlier = 0;
        foreach ($this->earlierOrders[$id] ?? [] as [$date, $qty]) {
            if ($date->gte($limit)) {
                $earlier += $qty;
            }
        }

        return ($this->onOrder[$id] ?? 0) + $earlier;
    }

    private function dailyDemand(int $id, Carbon $day): float
    {
        $from = $day->copy()->subDays(30)->toDateString();
        $sum = 0;
        foreach ($this->sold[$id] ?? [] as $date => $qty) {
            if ($date >= $from) {
                $sum += $qty;
            }
        }

        return $sum / 30;
    }

    private function batchFor(Medicine $m, Carbon $at): array
    {
        $last = $this->lastBatch[$m->id] ?? null;
        if ($last && $last[1]->gt($at->copy()->addMonths(12)) && mt_rand(1, 100) <= self::BATCH_REUSE_CHANCE) {
            return $last;
        }

        [$minMonths, $maxMonths] = match (true) {
            $m->category?->name === 'Alat Kesehatan' => [36, 60],
            in_array($m->unit?->name, ['Botol', 'Tube', 'Kaleng'], true) => [15, 30],
            default => [18, 36],
        };
        $ed = $at->copy()->startOfMonth()->addMonths(mt_rand($minMonths, $maxMonths));

        $yy = $at->format('y');
        $mm = $at->format('m');
        $batch = match ($m->id % 4) {
            0 => $yy.$mm.str_pad((string) mt_rand(1, 999), 3, '0', STR_PAD_LEFT),
            1 => chr(mt_rand(65, 90)).mt_rand(1, 9).chr(mt_rand(65, 90)).str_pad((string) mt_rand(0, 999), 3, '0', STR_PAD_LEFT),
            2 => mt_rand(10, 99).chr(mt_rand(65, 90)).str_pad((string) mt_rand(0, 9999), 4, '0', STR_PAD_LEFT),
            default => (string) mt_rand(10000, 99999),
        };

        return $this->lastBatch[$m->id] = [$batch, $ed];
    }

    private function nextInvoice(string $code, Carbon $at): string
    {
        $supplier = $this->suppliers[$code];
        do {
            $this->invoiceSeq[$code] += $code === 'NPM' ? mt_rand(15, 45) : mt_rand(8, 60);
            $seq = $this->invoiceSeq[$code];
            $yy = $at->format('y');
            $mm = $at->format('m');
            $no = match ($code) {
                'NPM' => sprintf('%05d/NPM/%d/%s', $seq, (int) $mm, $yy),
                'EPM' => sprintf('EPM/SMG/%s%s/%05d', $yy, $mm, $seq),
                'AMS' => sprintf('AMS%s%s%05d', $yy, $mm, $seq),
                'KF' => sprintf('KF-SMG/%s%s/%04d', $yy, $mm, $seq % 10000),
                'PV' => sprintf('%05d/PV/%s', $seq, $yy),
                'MPI' => sprintf('MPI/SMG/%s/%06d', $yy, $seq),
                'FAN' => sprintf('FAN-%s%s-%04d', $yy, $mm, $seq % 10000),
                default => sprintf('%s/KDS/%s%s/%04d', $code, $mm, $yy, $seq % 10000),
            };
        } while (ReceiveOrder::withTrashed()->where('supplier_id', $supplier->id)->where('invoice_number', $no)->exists());

        return $no;
    }
}
