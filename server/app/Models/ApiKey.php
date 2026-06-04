<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiKey extends Model
{
    use HasUuid;

    protected $fillable = [
        'organization_id',
        'name',
        'key_id',
        'secret_hash',
        'key_version',
        'is_active',
    ];

    protected $hidden = [
        'id',
        'secret_hash',
    ];

    protected function casts(): array
    {
        return [
            'key_version' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
