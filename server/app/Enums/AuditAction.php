<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditAction: string
{
    case ShipmentCreated = 'shipment.created';
    case ShipmentUpdated = 'shipment.updated';
    case ShipmentCancelled = 'shipment.cancelled';
    case ShipmentAssigned = 'shipment.assigned';
    case ShipmentStatusChanged = 'shipment.status_changed';
    case TruckCreated = 'truck.created';
    case TruckUpdated = 'truck.updated';
    case TruckActivated = 'truck.activated';
    case TruckDeactivated = 'truck.deactivated';
    case PaymentInitiated = 'payment.initiated';
    case PaymentVerified = 'payment.verified';
    case PaymentFailed = 'payment.failed';
    case RoleChanged = 'role.changed';
    case UserRegistered = 'user.registered';
    case UserLogin = 'user.login';
    case UserLogout = 'user.logout';
    case SessionRevoked = 'session.revoked';
    case TrackingLocationRecorded = 'tracking.location_recorded';
}
