<?php

declare(strict_types=1);

namespace App\Enums;

enum ShipmentStatus: string
{
    case Draft = 'DRAFT';
    case Pending = 'PENDING';
    case Accepted = 'ACCEPTED';
    case InTransit = 'IN_TRANSIT';
    case Delivered = 'DELIVERED';
    case Cancelled = 'CANCELLED';

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Draft => in_array($target, [self::Pending, self::Cancelled], true),
            self::Pending => in_array($target, [self::Accepted, self::Cancelled], true),
            self::Accepted => in_array($target, [self::InTransit, self::Cancelled], true),
            self::InTransit => $target === self::Delivered,
            self::Delivered => false,
            self::Cancelled => $target === self::Draft,
        };
    }
}
