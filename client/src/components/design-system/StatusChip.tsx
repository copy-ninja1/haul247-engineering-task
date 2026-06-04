"use client";

import { Chip } from "@heroui/react";
import type { ShipmentStatus, TruckStatus, PaymentStatus } from "@/types/api";
import { formatShipmentStatus } from "@/lib/shipment-labels";

const shipmentColors: Record<ShipmentStatus, "default" | "accent" | "success" | "warning" | "danger"> = {
  DRAFT: "default",
  PENDING: "warning",
  ACCEPTED: "accent",
  IN_TRANSIT: "accent",
  DELIVERED: "success",
  CANCELLED: "danger",
};

const truckColors: Record<TruckStatus, "default" | "accent" | "success" | "warning" | "danger"> = {
  AVAILABLE: "success",
  BUSY: "warning",
  OFFLINE: "default",
  MAINTENANCE: "danger",
};

const paymentColors: Record<PaymentStatus, "default" | "accent" | "success" | "warning" | "danger"> = {
  PENDING: "warning",
  SUCCESS: "success",
  FAILED: "danger",
  REVERSED: "default",
};

export function StatusChip({
  status,
  type = "shipment",
}: {
  status: string;
  type?: "shipment" | "truck" | "payment";
}) {
  let color: "default" | "accent" | "success" | "warning" | "danger" = "default";

  if (type === "shipment") {
    color = shipmentColors[status as ShipmentStatus] ?? "default";
  } else if (type === "truck") {
    color = truckColors[status as TruckStatus] ?? "default";
  } else {
    color = paymentColors[status as PaymentStatus] ?? "default";
  }

  const label =
    type === "shipment"
      ? formatShipmentStatus(status)
      : status.replace(/_/g, " ").toLowerCase();

  return (
    <Chip size="sm" color={color} variant="soft">
      {label}
    </Chip>
  );
}
