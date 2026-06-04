import type { AxiosError } from "axios";
import {
  decryptPayload,
  shouldDecryptPayload,
} from "@/lib/payload-encryption";

export type ApiErrorBody = {
  message?: string;
  errors?: Record<string, string[]>;
  request_id?: string;
  [key: string]: unknown;
};

const GENERIC_VALIDATION_MESSAGE = "The given data was invalid.";

export function formatValidationErrors(
  errors?: Record<string, string[]>,
): string | undefined {
  if (!errors) {
    return undefined;
  }

  const messages = Object.values(errors).flat().filter(Boolean);

  if (messages.length === 0) {
    return undefined;
  }

  if (messages.length === 1) {
    return messages[0];
  }

  return messages.slice(0, 3).join(" ");
}

export class ApiError extends Error {
  constructor(
    message: string,
    public status: number,
    public data?: ApiErrorBody,
    public requestId?: string,
  ) {
    super(message);
    this.name = "ApiError";
  }

  get validationErrors(): Record<string, string[]> | undefined {
    return this.data?.errors;
  }
}

async function resolveErrorBody(
  error: AxiosError,
): Promise<ApiErrorBody | undefined> {
  const response = error.response;
  if (!response) return undefined;

  const raw = response.data;

  if (shouldDecryptPayload(response.headers, raw)) {
    try {
      const plaintext = await decryptPayload(raw);
      return JSON.parse(plaintext) as ApiErrorBody;
    } catch {
      return { message: "Unable to read the error response from the server." };
    }
  }

  if (raw && typeof raw === "object") {
    return raw as ApiErrorBody;
  }

  if (typeof raw === "string" && raw.length > 0) {
    try {
      return JSON.parse(raw) as ApiErrorBody;
    } catch {
      return { message: raw };
    }
  }

  return undefined;
}

export async function parseApiError(error: unknown): Promise<ApiError> {
  if (error instanceof ApiError) return error;

  const axiosErr = error as AxiosError<ApiErrorBody>;
  const status = axiosErr.response?.status ?? 500;
  const body = await resolveErrorBody(axiosErr);
  const validationMessage = formatValidationErrors(body?.errors);
  const apiMessage =
    body?.message && body.message !== GENERIC_VALIDATION_MESSAGE
      ? body.message
      : undefined;

  const message =
    validationMessage ??
    apiMessage ??
    (status === 401
      ? "Your session has expired. Please sign in again."
      : status === 403
        ? "You do not have permission to perform this action."
        : status === 404
          ? "The requested resource was not found."
          : status === 422
            ? "Please check your input and try again."
            : status >= 500
              ? "Something went wrong on our end. Please try again later."
              : axiosErr.message || "An unexpected error occurred");

  return new ApiError(
    message,
    status,
    body,
    typeof body?.request_id === "string" ? body.request_id : undefined,
  );
}
