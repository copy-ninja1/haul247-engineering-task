<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RateLimitViolation extends Model
{
    protected $fillable = [
        'identifier',
        'limiter',
        'violations',
        'window_started_at',
    ];

    protected function casts(): array
    {
        return [
            'violations' => 'integer',
            'window_started_at' => 'datetime',
        ];
    }
}
