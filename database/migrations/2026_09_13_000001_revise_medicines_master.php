<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->foreignId('pack_unit_id')->nullable()->after('unit_id')->constrained('units')->restrictOnDelete();
            $table->unsignedInteger('pack_size')->nullable()->after('pack_unit_id');
        });

        $rows = DB::table('medicines')->select('id', 'name', 'dosage')->get();
        foreach ($rows as $row) {
            $dosage = trim((string) $row->dosage);
            if ($dosage === '') {
                continue;
            }
            $name = strtoupper(trim(preg_replace('/\s+/', ' ', $row->name)));
            $dosageUp = strtoupper($dosage);
            if (! str_contains($name, $dosageUp)) {
                $name .= ' '.$dosageUp;
            }
            DB::table('medicines')->where('id', $row->id)->update(['name' => $name]);
        }

        DB::table('medicines')->whereNull('pack_unit_id')->update(['pack_unit_id' => DB::raw('unit_id')]);
        DB::table('medicines')->whereNull('pack_size')->update(['pack_size' => 1]);

        $stripId = DB::table('units')->whereRaw('LOWER(name) = ?', ['strip'])->value('id');
        if ($stripId) {
            DB::table('medicines')->where('min_stock', '<=', 0)->where('unit_id', $stripId)->update(['min_stock' => 20]);
        }
        DB::table('medicines')->where('min_stock', '<=', 0)->update(['min_stock' => DB::raw('pack_size')]);

        $ids = DB::table('medicines')->orderBy('id')->pluck('id');
        foreach ($ids as $i => $id) {
            DB::table('medicines')->where('id', $id)->update(['code' => '__TMP__'.$id]);
        }
        foreach ($ids as $i => $id) {
            DB::table('medicines')->where('id', $id)->update(['code' => sprintf('OBT-%04d', $i + 1)]);
        }

        Schema::table('medicines', function (Blueprint $table) {
            $table->foreignId('pack_unit_id')->nullable(false)->change();
            $table->unsignedInteger('pack_size')->nullable(false)->change();
            $table->dropColumn(['dosage', 'photo', 'description', 'purchase_price', 'sale_price']);
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->index('name');
        });
    }

    public function down(): void
    {
    }
};
