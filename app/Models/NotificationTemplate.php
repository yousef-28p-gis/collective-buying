<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    protected $fillable = [
        'template_key',
        'locale',
        'channel',
        'subject',
        'body',
        'variables',
        'is_active',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
            'version' => 'integer',
        ];
    }
}
