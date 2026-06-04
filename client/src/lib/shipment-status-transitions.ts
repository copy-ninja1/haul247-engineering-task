import type { ShipmentStatus } from "@/types/api";

const TRANSITIONS: Record<ShipmentStatus, ShipmentStatus[]> = {
  DRAFT: ["PENDING", "CANCELLED"],
  PENDING: ["ACCEPTED", "CANCELLED"],
  ACCEPTED: ["IN_TRANSIT", "CANCELLED"],
  IN_TRANSIT: ["DELIVERED"],
  DELIVERED: [],
  CANCELLED: ["DRAFT"],
};

export function getAllowedShipmentStatusTransitions(
  from: ShipmentStatus,
): ShipmentStatus[] {
  return TRANSITIONS[from] ?? [];
}

export function canTransitionShipmentStatus(
  from: ShipmentStatus,
  to: ShipmentStatus,
): boolean {
  return getAllowedShipmentStatusTransitions(from).includes(to);
}

export function isTerminalShipmentStatus(status: ShipmentStatus): boolean {
  return getAllowedShipmentStatusTransitions(status).length === 0;
}

/** Bulk update when every selected row shares the same current status. */
export function getBulkAllowedShipmentStatusTransitions(
  statuses: ShipmentStatus[],
): ShipmentStatus[] {
  if (statuses.length === 0) return [];
  const first = statuses[0];
  if (!statuses.every((s) => s === first)) return [];
  return getAllowedShipmentStatusTransitions(first);
}
