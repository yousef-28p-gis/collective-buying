<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectiveOrderItem extends Model
{
    protected $fillable = [
        'collective_order_id',
        'product_id',
        'product_name',
        'sku',
        'quantity',
        'unit_price',
        'line_total',
        'currency',
        'product_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:4',
            'line_total' => 'decimal:4',
            'product_snapshot' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(CollectiveOrder::class, 'collective_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(CollectiveProduct::class, 'product_id');
    }
}
