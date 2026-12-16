<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineStock extends Model
{
    protected $fillable = [
        'medicine_id',
        'qty',
        'type_account',
        'batch_number',
        'expired_date',
        'date',
        'receive_order_id',
        'receive_order_item_id',
        'layer_stock_id',
        'medicine_stock_opname_id',
        'order_id',
        'hpp',
        'hpp_avg',
        'description',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'expired_date' => 'date',
        'hpp' => 'decimal:2',
        'hpp_avg' => 'integer',
    ];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function receiveOrder(): BelongsTo
    {
        return $this->belongsTo(ReceiveOrder::class);
    }

    public function receiveOrderItem(): BelongsTo
    {
        return $this->belongsTo(ReceiveOrderItem::class);
    }

    public function medicineStockOpname(): BelongsTo
    {
        return $this->belongsTo(MedicineStockOpname::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function layer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'layer_stock_id');
    }

    public function consumptions(): HasMany
    {
        return $this->hasMany(self::class, 'layer_stock_id');
    }

    public function scopeLayers(Builder $query): Builder
    {
        return $query->where('type_account', 'D');
    }

    public function scopeWithRemainingStock(Builder $query): Builder
    {
        return $query->whereRaw(
            'medicine_stocks.qty > (SELECT COALESCE(SUM(c.qty), 0) FROM medicine_stocks c WHERE c.layer_stock_id = medicine_stocks.id)'
        );
    }

    public function getRemainingAttribute(): int
    {
        if ($this->type_account !== 'D') {
            return 0;
        }

        $consumed = match (true) {
            array_key_exists('consumptions_sum_qty', $this->attributes) => $this->attributes['consumptions_sum_qty'],
            $this->relationLoaded('consumptions') => $this->consumptions->sum('qty'),
            default => $this->consumptions()->sum('qty'),
        };

        return (int) $this->qty - (int) $consumed;
    }

    public function isExpired(): bool
    {
        return $this->expired_date !== null && $this->expired_date->lte(today());
    }
}
