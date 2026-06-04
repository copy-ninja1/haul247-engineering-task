<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserDevice extends Model
{
    use HasUuid;

    protected $fillable = [
        'user_id',
        'name',
        'fingerprint_hash',
        'user_agent',
        'last_ip',
        'last_seen_at',
        'revoked_at',
    ];

    protected $hidden = [
        'id',
        'fingerprint_hash',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function refreshTokens(): HasMany
    {
        return $this->hasMany(RefreshToken::class, 'device_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class, 'device_id');
    }

    public function trackingRecords(): HasMany
    {
        return $this->hasMany(TrackingRecord::class, 'device_id');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }
}
