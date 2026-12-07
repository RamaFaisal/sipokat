<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->decimal('pack_price', 15, 2)->nullable()->after('price');
        });
        Schema::table('receive_order_items', function (Blueprint $table) {
            $table->decimal('pack_price', 15, 2)->nullable()->after('price');
        });

        $this->backfill('purchase_order_items');
        $this->backfill('receive_order_items');
    }

    private function backfill(string $table): void
    {
        DB::table($table)->whereNull('pack_price')->orderBy('id')->get()->each(function ($row) use ($table) {
            $packSize = max(1, (int) $row->pack_size);
            DB::table($table)->where('id', $row->id)->update([
                'pack_price' => round((float) $row->price * $packSize),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->dropColumn('pack_price');
        });
        Schema::table('receive_order_items', function (Blueprint $table) {
            $table->dropColumn('pack_price');
        });
    }
};
