<?php

namespace App\Models;

use App\Filament\Forms\PackLine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrder extends Model
{
    use SoftDeletes;

    public const CODE_PREFIX = 'PO';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'po_number',
        'supplier_id',
        'po_date',
        'status_receive_order',
        'created_by',
    ];

    protected $casts = [
        'po_date' => 'date',
    ];

    protected $attributes = [
        'status_receive_order' => self::STATUS_PENDING,
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receiveOrders(): HasMany
    {
        return $this->hasMany(ReceiveOrder::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status_receive_order, [self::STATUS_PENDING, self::STATUS_PARTIAL], true);
    }

    public function estimatedTotal(): float
    {
        return (float) $this->items->sum(
            fn (PurchaseOrderItem $i) => $i->pack_qty * (
                $i->pack_price !== null ? (float) $i->pack_price : PackLine::packPrice($i->price, $i->pack_size)
            )
        );
    }

    public function refreshReceiveStatus(): void
    {
        if ($this->status_receive_order === self::STATUS_CLOSED) {
            return;
        }

        $items = $this->items()->get();
        $received = $this->receivedQtyByMedicine();

        $anyReceived = false;
        $allReceived = $items->isNotEmpty();

        foreach ($items as $item) {
            $got = (int) ($received[$item->medicine_id] ?? 0);
            if ($got > 0) {
                $anyReceived = true;
            }
            if ($got < (int) $item->qty) {
                $allReceived = false;
            }
        }

        $status = $allReceived ? self::STATUS_RECEIVED : ($anyReceived ? self::STATUS_PARTIAL : self::STATUS_PENDING);

        static::query()->whereKey($this->id)->update(['status_receive_order' => $status]);
        $this->setAttribute('status_receive_order', $status);
        $this->syncOriginalAttribute('status_receive_order');
    }

    public function receivedQtyByMedicine(): array
    {
        return ReceiveOrderItem::query()
            ->whereHas('receiveOrder', fn ($q) => $q->where('purchase_order_id', $this->id))
            ->selectRaw('medicine_id, SUM(qty) as total')
            ->groupBy('medicine_id')
            ->pluck('total', 'medicine_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    public function remainingByMedicine(): array
    {
        $received = $this->receivedQtyByMedicine();

        return $this->items()->get()
            ->mapWithKeys(fn (PurchaseOrderItem $i) => [
                $i->medicine_id => max(0, (int) $i->qty - (int) ($received[$i->medicine_id] ?? 0)),
            ])
            ->all();
    }
}
