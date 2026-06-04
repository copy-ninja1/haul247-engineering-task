"use client";

import {
  keepPreviousData,
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import { queryKeys } from "@/lib/query-keys";
import * as api from "./payments.api";
import type { PaymentListParams } from "./payments.api";

export function usePaymentsQuery(params: PaymentListParams) {
  return useQuery({
    queryKey: queryKeys.payments.list(params),
    queryFn: ({ signal }) => api.listPayments(params, signal),
    placeholderData: keepPreviousData,
  });
}

export function useShipmentPaymentsQuery(shipmentUuid: string) {
  return useQuery({
    queryKey: queryKeys.payments.byShipment(shipmentUuid),
    queryFn: ({ signal }) => api.listShipmentPayments(shipmentUuid, signal),
    enabled: Boolean(shipmentUuid),
  });
}

export function useInitiatePaymentMutation(shipmentUuid: string) {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (payload: {
      amount_kobo: number;
      email?: string;
      callback_url?: string;
    }) => api.initiatePayment(shipmentUuid, payload),
    onSuccess: () => {
      qc.invalidateQueries({
        queryKey: queryKeys.payments.byShipment(shipmentUuid),
      });
    },
  });
}

export function useVerifyPaymentMutation() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: ({
      paymentUuid,
      reference,
    }: {
      paymentUuid: string;
      reference: string;
    }) => api.verifyPayment(paymentUuid, reference),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: queryKeys.payments.all });
    },
  });
}
