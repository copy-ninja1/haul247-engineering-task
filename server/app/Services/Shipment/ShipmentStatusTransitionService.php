<?php

declare(strict_types=1);

namespace App\Services\Shipment;

use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Enums\ShipmentStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Shipment;

class ShipmentStatusTransitionService
{
    public function __construct(
        private readonly ShipmentRepositoryInterface $shipmentRepository,
    ) {}

    /**
     * @throws InvalidStatusTransitionException
     */
    public function assertCanTransition(ShipmentStatus $from, ShipmentStatus $to): void
    {
        if (! $from->canTransitionTo($to)) {
            throw new InvalidStatusTransitionException($from, $to);
        }
    }

    public function transition(
        Shipment $shipment,
        ShipmentStatus $to,
        ?int $changedByUserId = null,
        ?string $notes = null,
    ): Shipment {
        $from = $shipment->status;
        $this->assertCanTransition($from, $to);

        return $this->shipmentRepository->updateStatus($shipment, $to, $changedByUserId, $notes);
    }
}
