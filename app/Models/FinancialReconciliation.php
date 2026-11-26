<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialReconciliation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'metadata' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }
}
