<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const FINAL_UNITS = [
        'Pcs' => 'PCS',
        'Strip' => 'STR',
        'Flask' => 'FLS',
        'Sachet' => 'SCH',
        'Box' => 'BOX',
        'Tube' => 'TUB',
    ];

    private const UNIT_REMAP = [
        'tablet' => 'Strip',
        'kapsul' => 'Strip',
        'sirup' => 'Flask',
        'botol' => 'Flask',
        'salep' => 'Tube',
    ];

    private const DEFAULT_UNIT = 'Pcs';

    public function up(): void
    {
        DB::transaction(function () {
            $finalIds = $this->ensureFinalUnits();

            $obsolete = DB::table('units')
                ->whereNotIn('id', array_values($finalIds))
                ->get(['id', 'name']);

            foreach ($obsolete as $unit) {
                $targetName = self::UNIT_REMAP[strtolower($unit->name)] ?? self::DEFAULT_UNIT;

                DB::table('medicines')
                    ->where('unit_id', $unit->id)
                    ->update([
                        'unit_id' => $finalIds[$targetName],
                        'updated_at' => now(),
                    ]);
            }

            DB::table('units')
                ->whereNotIn('id', array_values($finalIds))
                ->delete();

            $this->resyncMedicineCodes();
        });
    }

    public function down(): void
    {
    }

    private function ensureFinalUnits(): array
    {
        $ids = [];

        foreach (self::FINAL_UNITS as $name => $alias) {
            $existing = DB::table('units')->where('name', $name)->first(['id']);

            if ($existing) {
                DB::table('units')->where('id', $existing->id)->update([
                    'alias' => $alias,
                    'deleted_at' => null,
                    'updated_at' => now(),
                ]);
                $ids[$name] = $existing->id;

                continue;
            }

            $ids[$name] = DB::table('units')->insertGetId([
                'name' => $name,
                'alias' => $alias,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $ids;
    }

    private function resyncMedicineCodes(): void
    {
        $rows = DB::table('medicines')
            ->join('units', 'units.id', '=', 'medicines.unit_id')
            ->orderBy('medicines.id')
            ->get([
                'medicines.id',
                'medicines.code',
                'units.alias',
                'units.name as unit_name',
            ]);

        $byBase = [];

        foreach ($rows as $row) {
            $segments = explode('/', $row->code);

            if (count($segments) !== 5) {
                continue;
            }

            $alias = $row->alias ?: strtoupper(substr($row->unit_name, 0, 3));
            $base = $segments[0].'/'.$segments[1].'/'.$segments[2].'/'.strtoupper($alias);

            $byBase[$base][] = [
                'id' => $row->id,
                'seq' => (int) $segments[4],
            ];
        }

        $updates = [];

        foreach ($byBase as $base => $members) {
            usort($members, function (array $a, array $b) {
                return [$a['seq'], $a['id']] <=> [$b['seq'], $b['id']];
            });

            foreach ($members as $index => $member) {
                $updates[$member['id']] = $base.'/'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
            }
        }

        foreach (array_keys($updates) as $id) {
            DB::table('medicines')->where('id', $id)->update([
                'code' => '~MIGRASI~'.$id,
            ]);
        }

        foreach ($updates as $id => $code) {
            DB::table('medicines')->where('id', $id)->update([
                'code' => $code,
                'updated_at' => now(),
            ]);
        }
    }
};
