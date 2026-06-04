import { apiClient, apiRequest } from "@/services/api-client/client";
import type { PaginatedResponse, Payment } from "@/types/api";

export type PaymentListParams = {
  page?: number;
  per_page?: number;
  status?: string;
};

export async function listPayments(
  params: PaymentListParams,
  signal?: AbortSignal,
): Promise<PaginatedResponse<Payment>> {
  const response = await apiClient.get<PaginatedResponse<Payment>>(
    "/v1/payments",
    { params, signal },
  );
  return response.data;
}

export async function listShipmentPayments(
  shipmentUuid: string,
  signal?: AbortSignal,
): Promise<Payment[]> {
  const response = await apiClient.get<PaginatedResponse<Payment>>(
    `/v1/shipments/${shipmentUuid}/payments`,
    { signal },
  );
  return response.data.data;
}

export async function getPayment(
  uuid: string,
  signal?: AbortSignal,
): Promise<Payment> {
  return apiRequest<Payment>(
    { method: "GET", url: `/v1/payments/${uuid}` },
    signal,
  );
}

export async function initiatePayment(
  shipmentUuid: string,
  payload: {
    amount_kobo: number;
    email?: string;
    callback_url?: string;
  },
  signal?: AbortSignal,
): Promise<Payment> {
  return apiRequest<Payment>(
    {
      method: "POST",
      url: `/v1/shipments/${shipmentUuid}/payments/initiate`,
      data: {
        shipment_uuid: shipmentUuid,
        amount_kobo: payload.amount_kobo,
        email: payload.email,
        callback_url: payload.callback_url,
      },
    },
    signal,
  );
}

export async function verifyPayment(
  paymentUuid: string,
  reference: string,
  signal?: AbortSignal,
): Promise<Payment> {
  return apiRequest<Payment>(
    {
      method: "POST",
      url: `/v1/payments/${paymentUuid}/verify`,
      data: { reference },
    },
    signal,
  );
}
