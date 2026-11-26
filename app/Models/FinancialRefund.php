<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialRefund extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:4',
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function payment()
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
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
