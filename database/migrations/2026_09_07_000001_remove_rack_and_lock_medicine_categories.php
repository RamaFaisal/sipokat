<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FINAL_CATEGORIES = [
        'Obat Bebas' => 'OBB',
        'Obat Keras' => 'OBK',
    ];

    private const CATEGORY_REMAP = [
        'antibiotik' => 'Obat Keras',
        'analisik'   => 'Obat Bebas',
        'analgesik'  => 'Obat Bebas',
        'antiseptik' => 'Obat Bebas',
        'vitamin'    => 'Obat Bebas',
    ];

    private const DEFAULT_CATEGORY = 'Obat Bebas';

    public function up(): void
    {
        DB::transaction(function () {
            $finalIds = $this->ensureFinalCategories();

            $obsolete = DB::table('medicine_categories')
                ->whereNotIn('id', array_values($finalIds))
                ->get(['id', 'name']);

            foreach ($obsolete as $category) {
                $targetName = self::CATEGORY_REMAP[strtolower($category->name)] ?? self::DEFAULT_CATEGORY;

                DB::table('medicines')
                    ->where('category_id', $category->id)
                    ->update([
                        'category_id' => $finalIds[$targetName],
                        'updated_at' => now(),
                    ]);
            }

            DB::table('medicine_categories')
                ->whereNotIn('id', array_values($finalIds))
                ->delete();
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->dropForeign(['rack_id']);
            $table->dropColumn('rack_id');
        });

        Schema::dropIfExists('medicine_racks');
    }

    public function down(): void
    {
        Schema::create('medicine_racks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('medicines', function (Blueprint $table) {
            $table->foreignId('rack_id')
                ->nullable()
                ->after('unit_id')
                ->constrained('medicine_racks')
                ->cascadeOnDelete();
        });
    }

    private function ensureFinalCategories(): array
    {
        $ids = [];

        foreach (self::FINAL_CATEGORIES as $name => $alias) {
            $existing = DB::table('medicine_categories')
                ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                ->first();

            if ($existing) {
                DB::table('medicine_categories')
                    ->where('id', $existing->id)
                    ->update([
                        'name' => $name,
                        'alias' => $alias,
                        'deleted_at' => null,
                        'updated_at' => now(),
                    ]);

                $ids[$name] = $existing->id;

                continue;
            }

            $ids[$name] = DB::table('medicine_categories')->insertGetId([
                'name' => $name,
                'alias' => $alias,
                'description' => $name === 'Obat Keras'
                    ? 'Obat yang penyerahannya harus dengan resep dokter'
                    : 'Obat yang dapat dibeli bebas tanpa resep dokter',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $ids;
    }
};
