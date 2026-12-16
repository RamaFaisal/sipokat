<?php

use App\Models\MedicineStockOpname;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\ReceiveOrder;
use App\Support\DocumentNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PENANDA_SIMULASI = '[SIMULASI]';

    public function up(): void
    {
        DB::transaction(function () {
            $this->dropSeparator('purchase_orders', 'po_number', PurchaseOrder::CODE_PREFIX);
            $this->dropSeparator('receive_orders', 'receive_order_number', ReceiveOrder::CODE_PREFIX);
            $this->dropSeparator('orders', 'order_code', Order::CODE_PREFIX);
            $this->redateSimulatedSales();
            $this->renumberOpnames();
        });
    }

    public function down(): void
    {
    }

    private function dropSeparator(string $table, string $column, string $prefix): void
    {
        $rows = DB::table($table)
            ->select('id', $column)
            ->where($column, 'like', $prefix.'%')
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            $lama = (string) $row->{$column};

            if (! preg_match('/^'.preg_quote($prefix, '/').'\D?(\d{8})\D?(\d+)$/', $lama, $cocok)) {
                continue;
            }

            $baru = $prefix.$cocok[1].DocumentNumber::pad((int) $cocok[2]);

            if ($baru !== $lama) {
                DB::table($table)->where('id', $row->id)->update([$column => $baru]);
            }
        }
    }

    private function redateSimulatedSales(): void
    {
        $rows = DB::table('orders')
            ->select('id', 'order_date')
            ->where('note', 'like', self::PENANDA_SIMULASI.'%')
            ->orderBy('id')
            ->get();

        if ($rows->isEmpty()) {
            return;
        }

        foreach ($rows as $row) {
            DB::table('orders')->where('id', $row->id)->update(['order_code' => 'TMP'.$row->id]);
        }

        $urutanPerHari = [];

        foreach ($rows as $row) {
            $head = DocumentNumber::head(Order::CODE_PREFIX, Carbon::parse($row->order_date));

            if (! array_key_exists($head, $urutanPerHari)) {
                $lain = DB::table('orders')
                    ->where('order_code', 'like', $head.'%')
                    ->orderByDesc('order_code')
                    ->value('order_code');

                $urutanPerHari[$head] = $lain ? (int) substr($lain, strlen($head)) : 0;
            }

            $urutanPerHari[$head]++;

            DB::table('orders')
                ->where('id', $row->id)
                ->update(['order_code' => $head.DocumentNumber::pad($urutanPerHari[$head])]);
        }
    }

    private function renumberOpnames(): void
    {
        $rows = DB::table('medicine_stock_opnames')
            ->select('id', 'opname_number', 'opname_date')
            ->where('opname_number', 'like', MedicineStockOpname::CODE_PREFIX.'%')
            ->get()
            ->filter(fn ($row) => (bool) preg_match('/^'.MedicineStockOpname::CODE_PREFIX.'\d+$/', (string) $row->opname_number))
            ->sortBy(fn ($row) => (int) substr((string) $row->opname_number, strlen(MedicineStockOpname::CODE_PREFIX)))
            ->values();

        $urutanPerHari = [];

        foreach ($rows as $row) {
            $head = DocumentNumber::head(MedicineStockOpname::CODE_PREFIX, Carbon::parse($row->opname_date));
            $urutanPerHari[$head] = ($urutanPerHari[$head] ?? 0) + 1;

            DB::table('medicine_stock_opnames')
                ->where('id', $row->id)
                ->update(['opname_number' => $head.DocumentNumber::pad($urutanPerHari[$head])]);
        }
    }
};
