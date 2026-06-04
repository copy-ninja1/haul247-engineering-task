"use client";

import {
  keepPreviousData,
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import { queryKeys } from "@/lib/query-keys";
import * as api from "./shipments.api";
import type { ShipmentListParams, StoreShipmentPayload } from "./shipments.api";
import type { ShipmentStatus } from "@/types/api";

export function useShipmentsQuery(params: ShipmentListParams) {
  return useQuery({
    queryKey: queryKeys.shipments.list(params),
    queryFn: ({ signal }) => api.listShipments(params, signal),
    placeholderData: keepPreviousData,
  });
}

export function useShipmentQuery(uuid: string) {
  return useQuery({
    queryKey: queryKeys.shipments.detail(uuid),
    queryFn: ({ signal }) => api.getShipment(uuid, signal),
    enabled: Boolean(uuid),
  });
}

export function useCreateShipmentMutation() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (payload: StoreShipmentPayload) => api.createShipment(payload),
    onSuccess: () => qc.invalidateQueries({ queryKey: queryKeys.shipments.all }),
  });
}

export function useUpdateShipmentMutation(uuid: string) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (payload: Partial<StoreShipmentPayload>) =>
      api.updateShipment(uuid, payload),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.shipments.detail(uuid) });
      qc.invalidateQueries({ queryKey: queryKeys.shipments.all });
    },
  });
}

export function useCancelShipmentMutation() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: ({ uuid, notes }: { uuid: string; notes?: string }) =>
      api.cancelShipment(uuid, notes),
    onSuccess: (_, { uuid }) => {
      qc.invalidateQueries({ queryKey: queryKeys.shipments.detail(uuid) });
      qc.invalidateQueries({ queryKey: queryKeys.shipments.all });
    },
  });
}

export function useAssignTruckMutation(shipmentUuid: string) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (truckUuid: string) =>
      api.assignTruck(shipmentUuid, truckUuid),
    onSuccess: () => {
      qc.invalidateQueries({
        queryKey: queryKeys.shipments.detail(shipmentUuid),
      });
      qc.invalidateQueries({ queryKey: queryKeys.shipments.all });
      qc.invalidateQueries({ queryKey: queryKeys.trucks.all });
    },
  });
}

export function useUpdateShipmentStatusMutation(shipmentUuid: string) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: ({
      status,
      notes,
    }: {
      status: ShipmentStatus;
      notes?: string;
    }) => api.updateShipmentStatus(shipmentUuid, status, notes),
    onSuccess: () => {
      qc.invalidateQueries({
        queryKey: queryKeys.shipments.detail(shipmentUuid),
      });
      qc.invalidateQueries({ queryKey: queryKeys.shipments.all });
    },
  });
}
