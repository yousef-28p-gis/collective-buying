<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'user_id', 'wallet_id', 'collective_order_id',
        'payment_number', 'idempotency_key', 'payment_method',
        'provider', 'provider_reference', 'amount', 'currency',
        'status', 'submitted_at', 'confirmed_at',
        'reviewed_by', 'review_notes', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'submitted_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(CollectiveOrder::class, 'collective_order_id');
    }
}
