<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('medicines')
                ->where('code', 'like', 'OBT-%')
                ->orderBy('id')
                ->get(['id', 'code'])
                ->each(fn ($m) => DB::table('medicines')
                    ->where('id', $m->id)
                    ->update(['code' => 'OBT'.substr($m->code, 4)]));

            $target = DB::table('medicine_categories')->whereNull('deleted_at')->where('name', 'Obat Bebas')->value('id');
            $obsolete = DB::table('medicine_categories')->where('name', 'Obat Bebas Terbatas')->pluck('id');

            if ($target && $obsolete->isNotEmpty()) {
                DB::table('medicines')->whereIn('category_id', $obsolete)->update(['category_id' => $target]);
                DB::table('medicine_categories')->whereIn('id', $obsolete)->delete();
            }
        });
    }

    public function down(): void
    {
        DB::table('medicines')
            ->where('code', 'like', 'OBT%')
            ->where('code', 'not like', 'OBT-%')
            ->orderBy('id')
            ->get(['id', 'code'])
            ->each(fn ($m) => DB::table('medicines')
                ->where('id', $m->id)
                ->update(['code' => 'OBT-'.substr($m->code, 3)]));
    }
};
