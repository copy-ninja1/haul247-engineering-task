<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\ShipmentStatus;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShipmentStatusTransitionTest extends TestCase
{
    #[Test]
    public function it_allows_valid_shipment_status_transitions(): void
    {
        $this->assertTrue(ShipmentStatus::Draft->canTransitionTo(ShipmentStatus::Pending));
        $this->assertTrue(ShipmentStatus::Pending->canTransitionTo(ShipmentStatus::Accepted));
        $this->assertTrue(ShipmentStatus::Accepted->canTransitionTo(ShipmentStatus::InTransit));
        $this->assertTrue(ShipmentStatus::InTransit->canTransitionTo(ShipmentStatus::Delivered));
    }

    #[Test]
    public function it_rejects_invalid_shipment_status_transitions(): void
    {
        $this->assertFalse(ShipmentStatus::Delivered->canTransitionTo(ShipmentStatus::Pending));
        $this->assertFalse(ShipmentStatus::InTransit->canTransitionTo(ShipmentStatus::Draft));
        $this->assertFalse(ShipmentStatus::Cancelled->canTransitionTo(ShipmentStatus::Accepted));
    }

    #[Test]
    public function it_allows_reopening_cancelled_shipments_to_draft(): void
    {
        $this->assertTrue(ShipmentStatus::Cancelled->canTransitionTo(ShipmentStatus::Draft));
    }
}
