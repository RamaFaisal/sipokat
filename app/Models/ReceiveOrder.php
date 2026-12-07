<?php

namespace App\Models;

use App\Filament\Forms\PackLine;
use App\Services\StockMovementService;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceiveOrder extends Model
{
    use SoftDeletes;

    public const CODE_PREFIX = 'RO';

    protected $fillable = [
        'receive_order_number',
        'invoice_number',
        'purchase_order_id',
        'supplier_id',
        'receive_date',
        'received_by',
    ];

    protected $casts = [
        'receive_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::deleting(function (ReceiveOrder $doc) {
            $movement = app(StockMovementService::class);
            $movement->refreshStockStatus($movement->reverseReceipt($doc));
        });

        static::deleted(function (ReceiveOrder $doc) {
            $doc->purchaseOrder?->refreshReceiveStatus();
        });
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReceiveOrderItem::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function total(): float
    {
        return (float) $this->items->sum(
            fn (ReceiveOrderItem $i) => $i->pack_qty * (
                $i->pack_price !== null ? (float) $i->pack_price : PackLine::packPrice($i->price, $i->pack_size)
            )
        );
    }

    public static function nextNumber(?\DateTimeInterface $date = null): string
    {
        return DocumentNumber::next(self::CODE_PREFIX, 'receive_orders', 'receive_order_number', $date);
    }
}
