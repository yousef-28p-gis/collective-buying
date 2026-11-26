<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialPeriod extends Model
{
    protected $fillable = [
        'name',
        'starts_on',
        'ends_on',
        'status',
        'closed_at',
        'closed_by',
        'closing_notes',
        'opened_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function containsDate(string $date): bool
    {
        return $date >= $this->starts_on->toDateString()
            && $date <= $this->ends_on->toDateString();
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
