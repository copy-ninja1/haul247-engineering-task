"use client";

import {
  keepPreviousData,
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import { queryKeys } from "@/lib/query-keys";
import * as api from "./trucks.api";
import type { StoreTruckPayload, TruckListParams } from "./trucks.api";

export function useTrucksQuery(params: TruckListParams) {
  return useQuery({
    queryKey: queryKeys.trucks.list(params),
    queryFn: ({ signal }) => api.listTrucks(params, signal),
    placeholderData: keepPreviousData,
  });
}

export function useAvailableTrucksQuery() {
  return useQuery({
    queryKey: queryKeys.trucks.available(),
    queryFn: ({ signal }) => api.listAvailableTrucks(signal),
  });
}

export function useTruckQuery(uuid: string) {
  return useQuery({
    queryKey: queryKeys.trucks.detail(uuid),
    queryFn: ({ signal }) => api.getTruck(uuid, signal),
    enabled: Boolean(uuid),
  });
}

export function useCreateTruckMutation() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (payload: StoreTruckPayload) => api.createTruck(payload),
    onSuccess: () => qc.invalidateQueries({ queryKey: queryKeys.trucks.all }),
  });
}

export function useActivateTruckMutation() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (uuid: string) => api.activateTruck(uuid),
    onSuccess: () => qc.invalidateQueries({ queryKey: queryKeys.trucks.all }),
  });
}

export function useDeactivateTruckMutation() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (uuid: string) => api.deactivateTruck(uuid),
    onSuccess: () => qc.invalidateQueries({ queryKey: queryKeys.trucks.all }),
  });
}
