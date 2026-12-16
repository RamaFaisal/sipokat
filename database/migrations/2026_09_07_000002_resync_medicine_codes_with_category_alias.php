<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('medicines')
            ->join('medicine_categories', 'medicine_categories.id', '=', 'medicines.category_id')
            ->orderBy('medicines.id')
            ->get([
                'medicines.id',
                'medicines.code',
                'medicine_categories.alias',
                'medicine_categories.name as category_name',
            ]);

        $byBase = [];

        foreach ($rows as $row) {
            $segments = explode('/', $row->code);

            if (count($segments) !== 5) {
                continue;
            }

            $alias = $row->alias ?: strtoupper(substr($row->category_name, 0, 3));
            $base = $segments[0].'/'.$segments[1].'/'.strtoupper($alias).'/'.$segments[3];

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

        DB::transaction(function () use ($updates) {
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
        });
    }

    public function down(): void
    {
    }
};
