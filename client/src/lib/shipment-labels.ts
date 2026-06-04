import type { ShipmentStatus } from "@/types/api";

const SHIPMENT_STATUS_LABELS: Record<ShipmentStatus, string> = {
  DRAFT: "Draft",
  PENDING: "Pending",
  ACCEPTED: "Accepted",
  IN_TRANSIT: "In transit",
  DELIVERED: "Delivered",
  CANCELLED: "Cancelled",
};

export function formatShipmentStatus(status: ShipmentStatus | string): string {
  return (
    SHIPMENT_STATUS_LABELS[status as ShipmentStatus] ??
    status.replace(/_/g, " ").toLowerCase()
  );
}

export const ACTIVE_SHIPMENT_STATUSES: ShipmentStatus[] = [
  "PENDING",
  "ACCEPTED",
  "IN_TRANSIT",
];
