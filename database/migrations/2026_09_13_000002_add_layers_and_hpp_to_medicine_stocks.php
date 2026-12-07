<?php

use App\Services\StockMovementService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicine_stocks', function (Blueprint $table) {
            $table->string('batch_number')->nullable()->after('type_account');
            $table->date('expired_date')->nullable()->after('batch_number');
            $table->foreignId('receive_order_item_id')->nullable()->after('receive_order_id')
                ->constrained('receive_order_items')->nullOnDelete();
            $table->foreignId('layer_stock_id')->nullable()->after('receive_order_item_id')
                ->constrained('medicine_stocks')->restrictOnDelete();
            $table->unsignedInteger('hpp_avg')->nullable()->after('hpp')
                ->comment('HPP rata-rata bergerak sesudah baris ini');
            $table->index(['medicine_id', 'expired_date']);
        });

        DB::table('medicine_stocks')->whereNotNull('deleted_at')->delete();
        DB::table('medicine_stocks')
            ->whereIn('receive_order_id', DB::table('receive_orders')->whereNotNull('deleted_at')->pluck('id'))
            ->delete();
        DB::table('medicine_stocks')
            ->whereIn('order_id', DB::table('orders')->whereNotNull('deleted_at')->pluck('id'))
            ->delete();
        DB::table('medicine_stocks')
            ->whereIn('medicine_stock_opname_id', DB::table('medicine_stock_opnames')->whereNotNull('deleted_at')->pluck('id'))
            ->delete();

        Schema::table('medicine_stocks', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        $items = DB::table('receive_order_items')->whereNotNull('expired_date')->select('id', 'expired_date')->get();
        foreach ($items as $item) {
            $firstOfMonth = substr((string) $item->expired_date, 0, 7).'-01';
            if ((string) $item->expired_date !== $firstOfMonth) {
                DB::table('receive_order_items')->where('id', $item->id)->update(['expired_date' => $firstOfMonth]);
            }
        }

        $rows = DB::table('medicine_stocks')
            ->where('type_account', 'D')
            ->whereNotNull('receive_order_id')
            ->select('id', 'receive_order_id', 'medicine_id')
            ->get();
        foreach ($rows as $row) {
            $item = DB::table('receive_order_items')
                ->where('receive_order_id', $row->receive_order_id)
                ->where('medicine_id', $row->medicine_id)
                ->orderBy('id')
                ->first(['id', 'batch_number', 'expired_date']);
            if (! $item) {
                continue;
            }
            DB::table('medicine_stocks')->where('id', $row->id)->update([
                'receive_order_item_id' => $item->id,
                'batch_number' => $item->batch_number,
                'expired_date' => $item->expired_date,
            ]);
        }

        $service = app(StockMovementService::class);
        foreach (DB::table('medicine_stocks')->distinct()->pluck('medicine_id') as $medicineId) {
            $service->replayHpp((int) $medicineId);
        }
    }

    public function down(): void
    {
    }
};
