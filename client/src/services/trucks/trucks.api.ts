import { apiClient, apiRequest } from "@/services/api-client/client";
import type { PaginatedResponse, Truck, TruckStatus } from "@/types/api";

export type TruckListParams = {
  page?: number;
  per_page?: number;
  status?: TruckStatus;
  search?: string;
};

export async function listTrucks(
  params: TruckListParams,
  signal?: AbortSignal,
): Promise<PaginatedResponse<Truck>> {
  const response = await apiClient.get<PaginatedResponse<Truck>>(
    "/v1/trucks",
    { params, signal },
  );
  return response.data;
}

export async function listAvailableTrucks(
  signal?: AbortSignal,
): Promise<Truck[]> {
  const response = await apiClient.get<{ data: Truck[] }>(
    "/v1/trucks-available",
    { signal },
  );
  return response.data.data;
}

export async function getTruck(
  uuid: string,
  signal?: AbortSignal,
): Promise<Truck> {
  return apiRequest<Truck>(
    { method: "GET", url: `/v1/trucks/${uuid}` },
    signal,
  );
}

export type StoreTruckPayload = {
  registration_number: string;
  capacity_tons: number;
  status?: TruckStatus;
};

export async function createTruck(
  payload: StoreTruckPayload,
  signal?: AbortSignal,
): Promise<Truck> {
  return apiRequest<Truck>(
    { method: "POST", url: "/v1/trucks", data: payload },
    signal,
  );
}

export async function updateTruck(
  uuid: string,
  payload: Partial<StoreTruckPayload>,
  signal?: AbortSignal,
): Promise<Truck> {
  return apiRequest<Truck>(
    { method: "PATCH", url: `/v1/trucks/${uuid}`, data: payload },
    signal,
  );
}

export async function activateTruck(
  uuid: string,
  signal?: AbortSignal,
): Promise<Truck> {
  return apiRequest<Truck>(
    { method: "POST", url: `/v1/trucks/${uuid}/activate` },
    signal,
  );
}

export async function deactivateTruck(
  uuid: string,
  signal?: AbortSignal,
): Promise<Truck> {
  return apiRequest<Truck>(
    { method: "POST", url: `/v1/trucks/${uuid}/deactivate` },
    signal,
  );
}
