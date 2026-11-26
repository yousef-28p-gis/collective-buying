<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberProfile extends Model
{
    protected $fillable = [
        'user_id', 'full_name', 'nationality', 'birth_date',
        'city', 'address', 'postal_code', 'preferences',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'preferences' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
