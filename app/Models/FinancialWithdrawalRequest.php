<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialWithdrawalRequest extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
