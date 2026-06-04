<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiShipmentAnalysis extends Model
{
    use HasUuid;

    protected $table = 'ai_shipment_analyses';

    protected $fillable = [
        'shipment_id',
        'requested_by_user_id',
        'risk_score',
        'delay_probability',
        'alerts',
        'analysis_payload',
    ];

    protected $hidden = [
        'id',
    ];

    protected function casts(): array
    {
        return [
            'risk_score' => 'decimal:2',
            'delay_probability' => 'decimal:4',
            'alerts' => 'array',
            'analysis_payload' => 'array',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }
}
