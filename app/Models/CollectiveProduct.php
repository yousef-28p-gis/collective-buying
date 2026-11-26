<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectiveProduct extends Model
{
    protected $fillable = [
        'category_id', 'supplier_id', 'sku', 'name', 'slug',
        'description', 'unit', 'unit_size', 'currency',
        'minimum_order_quantity', 'maximum_order_quantity',
        'specifications', 'status',
    ];

    protected function casts(): array
    {
        return [
            'unit_size' => 'decimal:3',
            'minimum_order_quantity' => 'integer',
            'maximum_order_quantity' => 'integer',
            'specifications' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(SupplierProfile::class, 'supplier_id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class, 'product_id');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(BuyingGroup::class, 'product_id');
    }
}
