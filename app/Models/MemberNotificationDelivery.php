<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberNotificationDelivery extends Model
{
    protected $fillable = [
        'user_id',
        'category',
        'channel',
        'idempotency_key',
        'status',
        'payload',
        'attempts',
        'available_at',
        'sent_at',
        'failed_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'available_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
            'processing_started_at' => 'datetime',
        ];
    }
}
