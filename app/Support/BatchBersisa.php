<?php

namespace App\Support;

use App\Models\MedicineStock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class BatchBersisa
{
    public static function query(): Builder
    {
        return MedicineStock::query()->fromSub(self::kelompok(), 'medicine_stocks');
    }

    private static function kelompok(): QueryBuilder
    {
        $sisaLapisan = 'medicine_stocks.qty - coalesce((select sum(c.qty) from medicine_stocks c'
            .' where c.layer_stock_id = medicine_stocks.id), 0)';

        return DB::table('medicine_stocks')
            ->where('medicine_stocks.type_account', 'D')
            ->whereNotNull('medicine_stocks.expired_date')
            ->whereExists(fn (QueryBuilder $q) => $q->select(DB::raw(1))
                ->from('medicines')
                ->whereColumn('medicines.id', 'medicine_stocks.medicine_id')
                ->where('medicines.status', 'active')
                ->whereNull('medicines.deleted_at'))
            ->selectRaw('min(medicine_stocks.id) as id')
            ->selectRaw('medicine_stocks.medicine_id')
            ->selectRaw('medicine_stocks.batch_number')
            ->selectRaw('min(medicine_stocks.expired_date) as expired_date')
            ->selectRaw("sum({$sisaLapisan}) as sisa")
            ->selectRaw("sum(({$sisaLapisan}) * medicine_stocks.hpp) as nilai")
            ->selectRaw('count(*) as jumlah_lapisan')
            ->groupBy('medicine_stocks.medicine_id', 'medicine_stocks.batch_number')
            ->havingRaw('sisa > 0');
    }

    public static function perObat(): Builder
    {
        $perObat = DB::query()
            ->fromSub(self::kelompok(), 'batch')
            ->selectRaw('min(batch.id) as id')
            ->selectRaw('batch.medicine_id')
            ->selectRaw('min(batch.expired_date) as expired_date')
            ->selectRaw('sum(batch.sisa) as sisa')
            ->selectRaw('sum(batch.nilai) as nilai')
            ->selectRaw('count(*) as jumlah_batch')
            ->groupBy('batch.medicine_id');

        return MedicineStock::query()->fromSub($perObat, 'medicine_stocks');
    }

    public static function sisaHari(MedicineStock $batch): int
    {
        return (int) today()->diffInDays($batch->expired_date->startOfDay(), false);
    }
}
