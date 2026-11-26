<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BuyingGroup extends Model
{
    protected $fillable = [
        'product_id', 'created_by', 'group_code', 'title',
        'description', 'unit_price', 'currency', 'minimum_quantity',
        'target_quantity', 'maximum_quantity', 'reserved_quantity',
        'starts_at', 'ends_at', 'status', 'closed_at',
        'closure_reason',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:4',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'closed_at' => 'datetime',
            'minimum_quantity' => 'integer',
            'target_quantity' => 'integer',
            'maximum_quantity' => 'integer',
            'reserved_quantity' => 'integer',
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

    public function members(): HasMany
    {
        return $this->hasMany(BuyingGroupMember::class);
    }
}
