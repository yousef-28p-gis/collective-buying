<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPrice extends Model
{
    protected $fillable = [
        'product_id', 'unit_price', 'currency', 'minimum_quantity',
        'effective_from', 'effective_until', 'created_by', 'change_reason',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:4',
            'minimum_quantity' => 'integer',
            'effective_from' => 'datetime',
            'effective_until' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(CollectiveProduct::class, 'product_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
