"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { queryKeys } from "@/lib/query-keys";
import * as api from "./ai.api";

export function useAiAnalysisQuery(shipmentUuid: string) {
  return useQuery({
    queryKey: queryKeys.ai.analysis(shipmentUuid),
    queryFn: ({ signal }) => api.getLatestAnalysis(shipmentUuid, signal),
    enabled: Boolean(shipmentUuid),
  });
}

export function useAnalyzeShipmentMutation(shipmentUuid: string) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (asyncMode: boolean) =>
      api.analyzeShipment(shipmentUuid, asyncMode),
    onSuccess: (result) => {
      if ("risk_score" in result) {
        qc.setQueryData(queryKeys.ai.analysis(shipmentUuid), result);
      } else {
        setTimeout(() => {
          qc.invalidateQueries({
            queryKey: queryKeys.ai.analysis(shipmentUuid),
          });
        }, 3000);
      }
    },
  });
}
