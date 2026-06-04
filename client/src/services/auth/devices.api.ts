import { apiClient, apiRequest } from "@/services/api-client/client";
import type { Device, Session } from "@/types/api";

export async function listDevices(signal?: AbortSignal): Promise<Device[]> {
  const response = await apiClient.get<{ data: Device[] }>("/v1/devices", {
    signal,
  });
  return response.data.data;
}

export async function revokeDevice(
  uuid: string,
  signal?: AbortSignal,
): Promise<void> {
  await apiClient.delete(`/v1/devices/${uuid}`, { signal });
}

export async function listSessions(signal?: AbortSignal): Promise<Session[]> {
  const response = await apiClient.get<{ data: Session[] }>("/v1/sessions", {
    signal,
  });
  return response.data.data;
}

export async function revokeAllSessions(
  signal?: AbortSignal,
): Promise<{ revoked_count: number }> {
  return apiRequest(
    { method: "DELETE", url: "/v1/sessions" },
    signal,
  );
}

export async function revokeSession(
  uuid: string,
  signal?: AbortSignal,
): Promise<void> {
  await apiClient.delete(`/v1/sessions/${uuid}`, { signal });
}
