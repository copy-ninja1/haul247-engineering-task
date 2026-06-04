import { apiClient, apiRequest } from "@/services/api-client/client";
import type {
  LiveTracking,
  PaginatedResponse,
  TrackingRecord,
} from "@/types/api";

export async function getTrackingHistory(
  shipmentUuid: string,
  params: { page?: number; per_page?: number; since?: string },
  signal?: AbortSignal,
): Promise<PaginatedResponse<TrackingRecord> | { data: TrackingRecord[] }> {
  const response = await apiClient.get<
    PaginatedResponse<TrackingRecord> | { data: TrackingRecord[] }
  >(`/v1/shipments/${shipmentUuid}/tracking/history`, { params, signal });
  return response.data;
}

export async function getLiveTracking(
  shipmentUuid: string,
  signal?: AbortSignal,
): Promise<LiveTracking | null> {
  const response = await apiClient.get<{ data: LiveTracking | null }>(
    `/v1/shipments/${shipmentUuid}/tracking/live`,
    { signal },
  );
  return response.data.data;
}

export async function recordLocation(
  shipmentUuid: string,
  payload: {
    latitude: number;
    longitude: number;
    speed?: number;
    heading?: number;
    status_note?: string;
  },
  signal?: AbortSignal,
): Promise<TrackingRecord> {
  return apiRequest<TrackingRecord>(
    {
      method: "POST",
      url: `/v1/shipments/${shipmentUuid}/tracking/location`,
      data: payload,
    },
    signal,
  );
}
