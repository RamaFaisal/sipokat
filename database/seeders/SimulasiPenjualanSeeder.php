<?php

namespace Database\Seeders;

use App\Filament\Resources\Orders\Schemas\OrderForm;
use App\Models\Medicine;
use App\Models\Order;
use App\Models\ReceiveOrder;
use App\Models\User;
use App\Services\StockCardService;
use App\Services\StockMovementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class SimulasiPenjualanSeeder extends Seeder
{
    private const MARKUP = 1.25;

    private const SEED = 20260921;

    public function run(StockMovementService $movement, StockCardService $stockCard): void
    {
        if (Order::withTrashed()->exists()) {
            $this->command?->info('SimulasiPenjualanSeeder: sudah ada penjualan, dilewati.');

            return;
        }

        $userId = User::query()->value('id');
        $start = ($min = ReceiveOrder::min('receive_date')) ? Carbon::parse($min) : Carbon::today()->subDays(14);
        $end = Carbon::today();
        $days = max(1, (int) $start->diffInDays($end) + 1);

        mt_srand(self::SEED);

        $created = 0;
        foreach (Medicine::where('status', 'active')->orderBy('id')->get() as $medicine) {
            $available = $stockCard->availableStock($medicine->id);
            $hpp = $stockCard->currentHpp($medicine->id);
            if ($available <= 0 || $hpp === null) {
                continue;
            }

            $totalToSell = (int) round($available * (mt_rand(15, 45) / 100));
            if ($totalToSell <= 0) {
                continue;
            }

            $price = (int) (ceil($hpp * self::MARKUP / 100) * 100);
            $transactions = mt_rand(1, min(3, $totalToSell));
            $remaining = $totalToSell;

            for ($t = 0; $t < $transactions; $t++) {
                if ($remaining <= 0) {
                    break;
                }
                $left = $transactions - $t;
                $isLast = $t === $transactions - 1;
                $qty = $isLast
                    ? $remaining
                    : max(1, min($remaining, (int) round($remaining / $left * (mt_rand(60, 140) / 100))));

                $orderDate = $start->copy()->addDays(mt_rand(0, $days - 1));

                $order = Order::create([
                    'order_code' => OrderForm::generateOrderCode($orderDate),
                    'order_date' => $orderDate->toDateString(),
                    'grand_total' => $qty * $price,
                    'created_by' => $userId,
                ]);
                $order->items()->create([
                    'medicine_id' => $medicine->id,
                    'medicine_name' => $medicine->name,
                    'qty' => $qty,
                    'price' => $price,
                ]);

                try {
                    $movement->refreshStockStatus($movement->recordSale($order));
                    $created++;
                } catch (\RuntimeException) {
                    $order->items()->delete();
                    $order->delete();

                    break;
                }

                $remaining -= $qty;
            }
        }

        $this->command?->info("SimulasiPenjualanSeeder: {$created} transaksi penjualan simulasi dibuat.");
    }
}
