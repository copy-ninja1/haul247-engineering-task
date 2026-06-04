<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ShipmentStatus;
use App\Enums\TruckStatus;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Truck extends Model
{
    use HasUuid;
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'driver_id',
        'registration_number',
        'capacity_tons',
        'status',
        'current_latitude',
        'current_longitude',
    ];

    protected $hidden = [
        'id',
    ];

    protected function casts(): array
    {
        return [
            'status' => TruckStatus::class,
            'capacity_tons' => 'decimal:2',
            'current_latitude' => 'decimal:7',
            'current_longitude' => 'decimal:7',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ShipmentTruckAssignment::class);
    }

    public function hasInTransitShipment(): bool
    {
        if (array_key_exists('has_in_transit_shipment', $this->attributes)) {
            return (bool) $this->attributes['has_in_transit_shipment'];
        }

        return $this->shipments()
            ->where('status', ShipmentStatus::InTransit)
            ->exists();
    }
}
