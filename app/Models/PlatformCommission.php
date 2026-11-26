<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformCommission extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:4',
            'rate' => 'decimal:4',
            'commission_amount' => 'decimal:4',
            'recognized_at' => 'datetime',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(SupplierProfile::class, 'supplier_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
