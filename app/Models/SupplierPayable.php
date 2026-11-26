<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierPayable extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:4',
            'paid_amount' => 'decimal:4',
            'due_date' => 'date',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(SupplierProfile::class, 'supplier_id');
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayablePayment::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
