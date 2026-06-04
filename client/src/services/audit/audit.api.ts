import { apiClient } from "@/services/api-client/client";
import type { AuditLog, PaginatedResponse } from "@/types/api";

export type AuditListParams = {
  page?: number;
  per_page?: number;
  action?: string;
  resource_type?: string;
  search?: string;
};

export async function listAuditLogs(
  params: AuditListParams,
  signal?: AbortSignal,
): Promise<PaginatedResponse<AuditLog>> {
  const response = await apiClient.get<PaginatedResponse<AuditLog>>(
    "/v1/audit-logs",
    { params, signal },
  );
  return response.data;
}
