<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = [
        'user_id', 'currency', 'available_account_id',
        'reserved_account_id', 'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function availableAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'available_account_id');
    }

    public function reservedAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'reserved_account_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }
}
