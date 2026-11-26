<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectiveOrder extends Model
{
    protected $fillable = [
        'buying_group_id',
        'buying_group_member_id',
        'user_id',
        'product_id',
        'supplier_id',
        'order_number',
        'idempotency_key',
        'quantity',
        'unit_price',
        'subtotal',
        'total',
        'currency',
        'status',
        'placed_at',
        'cancelled_at',
        'cancellation_reason',
        'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:4',
            'subtotal' => 'decimal:4',
            'total' => 'decimal:4',
            'placed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(BuyingGroup::class, 'buying_group_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(BuyingGroupMember::class, 'buying_group_member_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(CollectiveProduct::class, 'product_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(SupplierProfile::class, 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CollectiveOrderItem::class);
    }
}
