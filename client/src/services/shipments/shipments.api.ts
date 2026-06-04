import { apiClient, apiRequest } from "@/services/api-client/client";
import type { PaginatedResponse, Shipment, ShipmentStatus } from "@/types/api";

export type ShipmentListParams = {
  page?: number;
  per_page?: number;
  status?: ShipmentStatus;
  search?: string;
  client_user_id?: number;
};

export async function listShipments(
  params: ShipmentListParams,
  signal?: AbortSignal,
): Promise<PaginatedResponse<Shipment>> {
  const response = await apiClient.get<PaginatedResponse<Shipment>>(
    "/v1/shipments",
    { params, signal },
  );
  return response.data;
}

export async function getShipment(
  uuid: string,
  signal?: AbortSignal,
): Promise<Shipment> {
  return apiRequest<Shipment>(
    { method: "GET", url: `/v1/shipments/${uuid}` },
    signal,
  );
}

export type StoreShipmentPayload = {
  reference: string;
  origin_address: string;
  destination_address: string;
  origin_latitude?: number;
  origin_longitude?: number;
  destination_latitude?: number;
  destination_longitude?: number;
  status?: ShipmentStatus;
  notes?: string;
  client_user_id?: number;
  cargo_weight_tons?: number;
};

export async function createShipment(
  payload: StoreShipmentPayload,
  signal?: AbortSignal,
): Promise<Shipment> {
  return apiRequest<Shipment>(
    { method: "POST", url: "/v1/shipments", data: payload },
    signal,
  );
}

export async function updateShipment(
  uuid: string,
  payload: Partial<StoreShipmentPayload>,
  signal?: AbortSignal,
): Promise<Shipment> {
  return apiRequest<Shipment>(
    { method: "PATCH", url: `/v1/shipments/${uuid}`, data: payload },
    signal,
  );
}

export async function deleteShipment(
  uuid: string,
  signal?: AbortSignal,
): Promise<void> {
  await apiClient.delete(`/v1/shipments/${uuid}`, { signal });
}

export async function cancelShipment(
  uuid: string,
  notes?: string,
  signal?: AbortSignal,
): Promise<Shipment> {
  return apiRequest<Shipment>(
    { method: "POST", url: `/v1/shipments/${uuid}/cancel`, data: { notes } },
    signal,
  );
}

export async function assignTruck(
  uuid: string,
  truckUuid: string,
  signal?: AbortSignal,
): Promise<Shipment> {
  return apiRequest<Shipment>(
    {
      method: "POST",
      url: `/v1/shipments/${uuid}/assign-truck`,
      data: { truck_uuid: truckUuid },
    },
    signal,
  );
}

export async function updateShipmentStatus(
  uuid: string,
  status: ShipmentStatus,
  notes?: string,
  signal?: AbortSignal,
): Promise<Shipment> {
  return apiRequest<Shipment>(
    {
      method: "PATCH",
      url: `/v1/shipments/${uuid}/status`,
      data: { status, notes },
    },
    signal,
  );
}
