<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\MedicineStock;
use App\Models\OrderItem;
use App\Models\SawCriteria;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SawCalculationService
{
    public const CRITERIA_CODES = ['C1', 'C2', 'C3', 'C4'];

    private const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private StockCardService $stockCard,
    ) {}

    public function calculateCached(Carbon $periodStart, Carbon $periodEnd): array
    {
        $key = 'saw:ranking:'.md5(implode('|', [
            $periodStart->toDateString(),
            $periodEnd->toDateString(),
            $this->stateStamp(),
        ]));

        return Cache::remember(
            $key,
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->calculate($periodStart, $periodEnd),
        );
    }

    private function stateStamp(): string
    {
        $ledger = DB::table('medicine_stocks')->selectRaw(
            'count(*) as jumlah, max(id) as id_terakhir, max(updated_at) as diubah,'
            .' sum(qty) as total_qty, sum(hpp_avg) as total_hpp, max(expired_date) as ed_terjauh'
        )->first();

        $medicines = DB::table('medicines')->orderBy('id')
            ->get(['id', 'min_stock', 'status', 'deleted_at']);

        $criteria = DB::table('saw_criteria')->orderBy('id')->get();

        return implode('|', [
            json_encode($ledger),
            md5((string) json_encode($medicines)),
            md5((string) json_encode($criteria)),
        ]);
    }

    public function calculate(Carbon $periodStart, Carbon $periodEnd): array
    {
        $periodStart = $periodStart->copy()->startOfDay();
        $periodEnd = $periodEnd->copy()->startOfDay();

        if ($periodStart->greaterThan($periodEnd)) {
            throw new \InvalidArgumentException('period_start harus lebih awal atau sama dengan period_end.');
        }

        $criteria = $this->activeCriteria();

        [$medicines, $excludedCount] = $this->alternatives();

        if ($medicines->isEmpty()) {
            throw new \RuntimeException('Tidak ada obat aktif dengan riwayat kartu stok untuk dihitung.');
        }

        $matrix = $this->buildDecisionMatrix($medicines, $criteria, $periodStart, $periodEnd);
        $normalized = $this->normalize($matrix, $criteria);
        $preferences = $this->calculatePreference($normalized, $criteria);
        $ranked = $this->rank($preferences, $matrix);

        $byId = $medicines->keyBy('id');

        $rows = [];
        foreach ($ranked as $entry) {
            $mid = $entry['medicine_id'];
            $medicine = $byId->get($mid);

            $rows[] = [
                '__key' => (string) $mid,
                'medicine_id' => $mid,
                'code' => $medicine?->code,
                'name' => $medicine?->name,
                'c1_raw' => $matrix[$mid]['raw']['C1'],
                'c1_stock' => $matrix[$mid]['meta']['stock'],
                'c1_min_stock' => $matrix[$mid]['meta']['min_stock'],
                'c2_raw' => $matrix[$mid]['raw']['C2'],
                'c3_raw' => $matrix[$mid]['raw']['C3'],
                'c4_raw' => $matrix[$mid]['raw']['C4'],
                'c1_score' => $matrix[$mid]['score']['C1'],
                'c2_score' => $matrix[$mid]['score']['C2'],
                'c3_score' => $matrix[$mid]['score']['C3'],
                'c4_score' => $matrix[$mid]['score']['C4'],
                'c1_norm' => round($normalized[$mid]['C1'], 6),
                'c2_norm' => round($normalized[$mid]['C2'], 6),
                'c3_norm' => round($normalized[$mid]['C3'], 6),
                'c4_norm' => round($normalized[$mid]['C4'], 6),
                'preference_value' => $entry['value'],
                'rank' => $entry['rank'],
                'sort_order' => $entry['sort_order'],
            ];
        }

        return [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'calculated_at' => now(),
            'criteria' => $criteria->values()
                ->map(fn (SawCriteria $c) => $c->only(['code', 'name', 'type', 'weight', 'scale_rules']))
                ->all(),
            'column_stats' => $this->columnStats($matrix, $criteria),
            'total_alternatives' => $medicines->count(),
            'excluded_count' => $excludedCount,
            'rows' => $rows,
        ];
    }

    protected function columnStats(array $matrix, Collection $criteria): array
    {
        $stats = [];

        foreach ($criteria as $code => $criterion) {
            $scores = array_map(fn ($row) => (int) ($row['score'][$code] ?? 0), $matrix);
            $positive = array_filter($scores, fn ($s) => $s > 0);

            $stats[$code] = [
                'min' => $positive === [] ? 0 : min($positive),
                'max' => $scores === [] ? 0 : max($scores),
            ];
        }

        return $stats;
    }

    public function activeCriteria(): Collection
    {
        $criteria = SawCriteria::where('is_active', true)->orderBy('sort_order')->get()->keyBy('code');

        $missing = array_diff(self::CRITERIA_CODES, $criteria->keys()->all());
        if (! empty($missing)) {
            throw new \RuntimeException('Kriteria SAW kurang lengkap. Hilang: '.implode(', ', $missing));
        }

        $total = round((float) $criteria->sum(fn (SawCriteria $c) => (float) $c->weight), 3);
        if (abs($total - 1.0) > 0.0005) {
            throw new \RuntimeException(sprintf('Total bobot kriteria harus 1,000 (sekarang %.3f).', $total));
        }

        return $criteria;
    }

    public function alternatives(): array
    {
        $withLedger = MedicineStock::query()->distinct()->pluck('medicine_id')->all();

        $active = Medicine::query()->where('status', 'active')->with('unit')->orderBy('id')->get();
        $medicines = $active->whereIn('id', $withLedger)->values();

        return [$medicines, $active->count() - $medicines->count()];
    }

    public function getRawValue(Medicine $medicine, string $code, Carbon $periodStart, Carbon $periodEnd): array
    {
        return match ($code) {
            'C1' => $this->stockRatio($medicine),
            'C2' => ['raw' => $this->getMonthlyDemand($medicine, $periodStart, $periodEnd), 'meta' => []],
            'C3' => ['raw' => $medicine->farthestExpiryDays(), 'meta' => []],
            'C4' => ['raw' => $this->stockCard->currentHpp($medicine->id), 'meta' => []],
            default => ['raw' => null, 'meta' => []],
        };
    }

    private function stockRatio(Medicine $medicine): array
    {
        $stock = $this->stockCard->availableStock($medicine->id);
        $min = max(1, (int) $medicine->min_stock);

        return [
            'raw' => round($stock / $min, 2),
            'meta' => ['stock' => $stock, 'min_stock' => $min],
        ];
    }

    public function getMonthlyDemand(Medicine $medicine, Carbon $start, Carbon $end): int
    {
        $totalQty = (int) OrderItem::where('medicine_id', $medicine->id)
            ->whereHas('order', function ($q) use ($start, $end) {
                $q->whereDate('order_date', '>=', $start->toDateString())
                    ->whereDate('order_date', '<=', $end->toDateString());
            })
            ->sum('qty');

        $days = max(1, (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);

        return (int) round(($totalQty / $days) * 30);
    }

    public function buildDecisionMatrix(
        Collection $medicines,
        Collection $criteria,
        Carbon $periodStart,
        Carbon $periodEnd,
    ): array {
        $matrix = [];

        foreach ($medicines as $medicine) {
            $raws = [];
            $scores = [];
            $meta = ['stock' => null, 'min_stock' => null];

            foreach ($criteria as $code => $criterion) {
                $value = $this->getRawValue($medicine, $code, $periodStart, $periodEnd);
                $raws[$code] = $value['raw'];
                $scores[$code] = $criterion->convertToScore($value['raw']);
                $meta = array_merge($meta, $value['meta']);
            }

            $matrix[$medicine->id] = [
                'raw' => $raws,
                'score' => $scores,
                'meta' => $meta,
            ];
        }

        return $matrix;
    }

    public function normalize(array $matrix, Collection $criteria): array
    {
        $normalized = [];

        foreach (array_keys($matrix) as $medicineId) {
            $normalized[$medicineId] = [];
        }

        foreach ($criteria as $code => $criterion) {
            $columnScores = array_map(fn ($row) => $row['score'][$code] ?? 0, $matrix);
            $isCost = $criterion->isCost();

            $max = max($columnScores);
            $positiveScores = array_filter($columnScores, fn ($s) => $s > 0);
            $min = ! empty($positiveScores) ? min($positiveScores) : 0;

            foreach ($matrix as $medicineId => $row) {
                $score = $row['score'][$code] ?? 0;

                if ($score <= 0) {
                    $normalized[$medicineId][$code] = 0;

                    continue;
                }

                $normalized[$medicineId][$code] = $isCost
                ? $min / $score
                : ($max > 0 ? $score / $max : 0);
            }
        }

        return $normalized;
    }

    public function calculatePreference(array $normalized, Collection $criteria): array
    {
        $preferences = [];

        foreach ($normalized as $medicineId => $norms) {
            $v = 0.0;
            foreach ($criteria as $code => $criterion) {
                $v += (float) $criterion->weight * (float) ($norms[$code] ?? 0);
            }
            $preferences[$medicineId] = round($v, 6);
        }

        return $preferences;
    }

    public function rank(array $preferences, array $matrix): array
    {
        $entries = [];
        foreach ($preferences as $mid => $value) {
            $entries[] = [
                'medicine_id' => (int) $mid,
                'value' => (float) $value,
                'c1' => (float) ($matrix[$mid]['raw']['C1'] ?? PHP_FLOAT_MAX),
                'c2' => (float) ($matrix[$mid]['raw']['C2'] ?? 0),
                'c3' => (float) ($matrix[$mid]['raw']['C3'] ?? PHP_FLOAT_MAX),
            ];
        }

        usort($entries, function (array $a, array $b) {
            return [$b['value'], $a['c1'], $b['c2'], $a['c3'], $a['medicine_id']]
            <=> [$a['value'], $b['c1'], $a['c2'], $b['c3'], $b['medicine_id']];
        });

        $ranked = [];
        $tier = 0;
        $previous = null;
        foreach ($entries as $i => $entry) {
            $key = number_format($entry['value'], 6, '.', '');
            if ($key !== $previous) {
                $tier++;
                $previous = $key;
            }
            $ranked[] = [
                'medicine_id' => $entry['medicine_id'],
                'value' => $entry['value'],
                'rank' => $tier,
                'sort_order' => $i + 1,
            ];
        }

        return $ranked;
    }
}
