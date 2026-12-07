<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receive_orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('ppn_rate')->nullable()->after('receive_date')
                ->comment('Tarif PPN faktur (%); null = faktur tidak mencantumkan pajak');
        });
    }

    public function down(): void
    {
        Schema::table('receive_orders', function (Blueprint $table) {
            $table->dropColumn('ppn_rate');
        });
    }
};
