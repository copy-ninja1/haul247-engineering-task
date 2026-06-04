"use client";

import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { queryKeys } from "@/lib/query-keys";
import * as api from "./audit.api";
import type { AuditListParams } from "./audit.api";

export function useAuditLogsQuery(params: AuditListParams) {
  return useQuery({
    queryKey: queryKeys.audit.list(params),
    queryFn: ({ signal }) => api.listAuditLogs(params, signal),
    placeholderData: keepPreviousData,
  });
}
