<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class RequestNonce extends Model
{
    use HasUuid;

    public const UPDATED_AT = null;

    protected $fillable = [
        'nonce',
        'signature_hash',
        'expires_at',
        'created_at',
    ];

    protected $hidden = [
        'id',
        'signature_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
