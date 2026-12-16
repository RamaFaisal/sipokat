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
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_no_payment_unique');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['status', 'no_payment']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('total');
        });

        Schema::table('medicine_stock_opname_items', function (Blueprint $table) {
            $table->foreignId('layer_stock_id')->nullable()->after('medicine_id')
                ->constrained('medicine_stocks')->nullOnDelete();
            $table->string('batch_number')->nullable()->after('layer_stock_id');
            $table->date('expired_date')->nullable()->after('batch_number');
        });

        $service = app(StockMovementService::class);
        $medicineIds = DB::table('medicine_stocks')->distinct()->pluck('medicine_id');
        foreach ($medicineIds as $medicineId) {
            $service->backfillLayers((int) $medicineId);
        }
        $service->refreshStockStatus($medicineIds->map(fn ($id) => (int) $id)->all());
    }

    public function down(): void
    {
    }
};
