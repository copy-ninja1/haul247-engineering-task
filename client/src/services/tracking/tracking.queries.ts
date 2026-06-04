"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { queryKeys } from "@/lib/query-keys";
import { LIVE_TRACKING_POLL_MS } from "@/lib/realtime";
import * as api from "./tracking.api";

export function useTrackingHistoryQuery(
  shipmentUuid: string,
  page = 1,
) {
  return useQuery({
    queryKey: queryKeys.tracking.history(shipmentUuid, page),
    queryFn: ({ signal }) =>
      api.getTrackingHistory(shipmentUuid, { page, per_page: 20 }, signal),
    enabled: Boolean(shipmentUuid),
  });
}

export function useLiveTrackingQuery(shipmentUuid: string, enabled = true) {
  return useQuery({
    queryKey: queryKeys.tracking.live(shipmentUuid),
    queryFn: ({ signal }) => api.getLiveTracking(shipmentUuid, signal),
    enabled: Boolean(shipmentUuid) && enabled,
    refetchInterval: LIVE_TRACKING_POLL_MS,
    refetchIntervalInBackground: false,
  });
}

export function useRecordLocationMutation(shipmentUuid: string) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (payload: {
      latitude: number;
      longitude: number;
      speed?: number;
      heading?: number;
      status_note?: string;
    }) => api.recordLocation(shipmentUuid, payload),
    onSuccess: () => {
      qc.invalidateQueries({
        queryKey: queryKeys.tracking.live(shipmentUuid),
      });
      qc.invalidateQueries({ queryKey: ["tracking", shipmentUuid] });
    },
  });
}
