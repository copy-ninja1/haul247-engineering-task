<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class EncryptionKeyVersion extends Model
{
    use HasUuid;

    protected $fillable = [
        'version',
        'encrypted_key',
        'is_active',
    ];

    protected $hidden = [
        'id',
        'encrypted_key',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
