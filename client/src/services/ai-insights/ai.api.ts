import { apiRequest } from "@/services/api-client/client";
import type { AiAnalysis } from "@/types/api";

export async function analyzeShipment(
  shipmentUuid: string,
  async = false,
  signal?: AbortSignal,
): Promise<AiAnalysis | { message: string; shipment_uuid: string }> {
  return apiRequest(
    {
      method: "POST",
      url: `/v1/shipments/${shipmentUuid}/ai/analyze`,
      data: { async },
    },
    signal,
  );
}

export async function getLatestAnalysis(
  shipmentUuid: string,
  signal?: AbortSignal,
): Promise<AiAnalysis | null> {
  try {
    return await apiRequest<AiAnalysis>(
      {
        method: "GET",
        url: `/v1/shipments/${shipmentUuid}/ai/analysis`,
      },
      signal,
    );
  } catch {
    return null;
  }
}
