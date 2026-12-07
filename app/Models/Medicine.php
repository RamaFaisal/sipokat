<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Medicine extends Model
{
    use SoftDeletes;

    protected $table = 'medicines';

    public const DEFAULT_MIN_STOCK_STRIP = 20;

    public const CODE_PREFIX = 'OBT';

    protected $fillable = [
        'code',
        'name',
        'category_id',
        'unit_id',
        'pack_unit_id',
        'pack_size',
        'min_stock',
        'stock_status',
        'status',
    ];

    protected static function booted(): void
    {
        static::creating(function (Medicine $medicine) {
            $medicine->name = self::normalizeName($medicine->name);

            if (blank($medicine->code)) {
                $medicine->code = self::nextCode();
            }

            if ((int) $medicine->min_stock <= 0) {
                $medicine->min_stock = self::defaultMinStock($medicine->unit_id, (int) $medicine->pack_size);
            }
        });

        static::updating(function (Medicine $medicine) {
            $medicine->name = self::normalizeName($medicine->name);
        });
    }

    public static function normalizeName(?string $name): string
    {
        return strtoupper(trim(preg_replace('/\s+/', ' ', (string) $name)));
    }

    public static function nextCode(): string
    {
        return DB::transaction(fn () => self::computeNextCode(lock: true));
    }

    public static function peekNextCode(): string
    {
        return self::computeNextCode(lock: false);
    }

    private static function computeNextCode(bool $lock): string
    {
        $query = static::withTrashed()
            ->where('code', 'like', self::CODE_PREFIX.'%')
            ->orderByDesc('code');

        if ($lock) {
            $query->lockForUpdate();
        }

        $last = $query->value('code');
        $next = $last ? ((int) substr($last, strlen(self::CODE_PREFIX))) + 1 : 1;

        return sprintf('%s%04d', self::CODE_PREFIX, $next);
    }

    public static function defaultMinStock(?int $unitId, int $packSize): int
    {
        $unitName = $unitId ? Unit::withTrashed()->whereKey($unitId)->value('name') : null;

        if ($unitName !== null && strtolower($unitName) === 'strip') {
            return self::DEFAULT_MIN_STOCK_STRIP;
        }

        return max(1, $packSize);
    }

    public function scopeWithAvailableStock(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        $sisaLapisan = '(select coalesce(sum(l.qty - coalesce((select sum(c.qty) from medicine_stocks c'
            .' where c.layer_stock_id = l.id), 0)), 0) from medicine_stocks l'
            .' where l.medicine_id = medicines.id and l.type_account = ?'
            .' and (l.expired_date is null or l.expired_date > ?))';

        $takTeratribusi = '(select coalesce(sum(u.qty), 0) from medicine_stocks u'
            .' where u.medicine_id = medicines.id and u.type_account = ? and u.layer_stock_id is null)';

        return $query
            ->select('medicines.*')
            ->selectRaw("{$sisaLapisan} - {$takTeratribusi} as stok_tersedia", ['D', today()->toDateString(), 'C']);
    }

    public function category()
    {
        return $this->belongsTo(MedicineCategories::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function packUnit()
    {
        return $this->belongsTo(Unit::class, 'pack_unit_id');
    }

    public function purchaseOrderItems()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function receiveOrderItems()
    {
        return $this->hasMany(ReceiveOrderItem::class);
    }

    public function stockEntries()
    {
        return $this->hasMany(MedicineStock::class);
    }

    public function packLabel(): string
    {
        $pack = $this->packUnit?->name ?? '-';
        $unit = $this->unit?->name ?? '';

        return sprintf('%s (%d %s)', $pack, $this->pack_size, $unit);
    }

    public function latestPurchasePrice(): ?float
    {
        $price = ReceiveOrderItem::query()
            ->where('receive_order_items.medicine_id', $this->id)
            ->join('receive_orders', 'receive_orders.id', '=', 'receive_order_items.receive_order_id')
            ->whereNull('receive_orders.deleted_at')
            ->orderByDesc('receive_orders.receive_date')
            ->orderByDesc('receive_order_items.id')
            ->value('receive_order_items.price');

        return $price === null ? null : (float) $price;
    }

    public function currentStock(): int
    {
        $in = $this->stockEntries()->where('type_account', 'D')->sum('qty');
        $out = $this->stockEntries()->where('type_account', 'C')->sum('qty');

        return (int) ($in - $out);
    }

    public function currentHpp(): ?int
    {
        $avg = $this->stockEntries()->whereNotNull('hpp_avg')->orderByDesc('date')->orderByDesc('id')->value('hpp_avg');

        return $avg === null ? null : (int) $avg;
    }

    public function availableStock(): int
    {
        return app(\App\Services\StockCardService::class)->availableStock($this->id);
    }

    public function farthestExpiryDate(): ?\Illuminate\Support\Carbon
    {
        $layer = app(\App\Services\StockCardService::class)
            ->sellableLayers($this->id)
            ->filter(fn (MedicineStock $l) => $l->expired_date !== null)
            ->sortByDesc(fn (MedicineStock $l) => $l->expired_date->timestamp)
            ->first();

        return $layer?->expired_date;
    }

    public function farthestExpiryDays(): int
    {
        $ed = $this->farthestExpiryDate();

        return $ed ? max(0, (int) today()->diffInDays($ed->copy()->startOfDay(), false)) : 0;
    }

    public function nearestExpiryDays(): ?int
    {
        $layer = app(\App\Services\StockCardService::class)
            ->sellableLayers($this->id)
            ->filter(fn (MedicineStock $l) => $l->expired_date !== null)
            ->first();

        return $layer ? (int) today()->diffInDays($layer->expired_date->copy()->startOfDay(), false) : null;
    }
}
