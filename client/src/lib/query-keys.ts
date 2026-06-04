import type { ShipmentListParams } from "@/services/shipments/shipments.api";
import type { TruckListParams } from "@/services/trucks/trucks.api";
import type { AuditListParams } from "@/services/audit/audit.api";

export const queryKeys = {
  auth: {
    me: ["auth", "me"] as const,
  },
  shipments: {
    all: ["shipments"] as const,
    list: (params: ShipmentListParams) =>
      [...queryKeys.shipments.all, "list", params] as const,
    detail: (uuid: string) =>
      [...queryKeys.shipments.all, uuid] as const,
  },
  trucks: {
    all: ["trucks"] as const,
    list: (params: TruckListParams) =>
      [...queryKeys.trucks.all, "list", params] as const,
    available: () => [...queryKeys.trucks.all, "available"] as const,
    detail: (uuid: string) => [...queryKeys.trucks.all, uuid] as const,
  },
  tracking: {
    history: (shipmentUuid: string, page: number) =>
      ["tracking", shipmentUuid, "history", page] as const,
    live: (shipmentUuid: string) =>
      ["tracking", shipmentUuid, "live"] as const,
  },
  payments: {
    all: ["payments"] as const,
    list: (params: Record<string, unknown>) =>
      [...queryKeys.payments.all, "list", params] as const,
    byShipment: (shipmentUuid: string) =>
      [...queryKeys.payments.all, "shipment", shipmentUuid] as const,
    detail: (uuid: string) =>
      [...queryKeys.payments.all, uuid] as const,
  },
  ai: {
    analysis: (shipmentUuid: string) =>
      ["ai", shipmentUuid, "analysis"] as const,
  },
  audit: {
    list: (params: AuditListParams) => ["audit", "list", params] as const,
  },
  devices: {
    all: ["devices"] as const,
  },
  sessions: {
    all: ["sessions"] as const,
  },
};
