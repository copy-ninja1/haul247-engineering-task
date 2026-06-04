import type { AxiosRequestConfig, AxiosResponse } from "axios";
import { toast } from "@/lib/toast";
import type { ApiError } from "./errors";

const DEFAULT_SUCCESS_MESSAGE = "Operation completed successfully";

const SILENT_POST_PATHS = [
  "/auth/refresh",
  "/auth/login",
  "/auth/register",
] as const;

function isPostRequest(config?: AxiosRequestConfig): boolean {
  return (config?.method ?? "get").toUpperCase() === "POST";
}

function resolveRequestPath(config?: AxiosRequestConfig): string {
  const url = config?.url ?? "";
  if (url.startsWith("http")) {
    try {
      return new URL(url).pathname;
    } catch {
      return url;
    }
  }

  return url.startsWith("/") ? url : `/${url}`;
}

function shouldNotifyPostToast(config?: AxiosRequestConfig): boolean {
  if (!isPostRequest(config) || config?.skipPostToast) {
    return false;
  }

  const path = resolveRequestPath(config);
  return !SILENT_POST_PATHS.some(
    (segment) => path.includes(segment) || path.endsWith(segment),
  );
}

function extractEnvelopeMessage(data: unknown): string | undefined {
  if (!data || typeof data !== "object" || !("message" in data)) {
    return undefined;
  }

  const message = (data as { message?: unknown }).message;
  return typeof message === "string" && message.trim().length > 0
    ? message.trim()
    : undefined;
}

export function notifyPostRequestSuccess(response: AxiosResponse): void {
  if (!shouldNotifyPostToast(response.config)) {
    return;
  }

  const message =
    extractEnvelopeMessage(response.data) ?? DEFAULT_SUCCESS_MESSAGE;
  toast.success(message);
}

export function notifyPostRequestError(
  config: AxiosRequestConfig | undefined,
  error: ApiError,
): void {
  if (!shouldNotifyPostToast(config)) {
    return;
  }

  toast.error(error.message);
}
