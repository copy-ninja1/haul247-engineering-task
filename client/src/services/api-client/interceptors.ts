import type {
  AxiosError,
  AxiosResponse,
  InternalAxiosRequestConfig,
} from "axios";
import { getDeviceFingerprint } from "@/lib/device-fingerprint";
import { buildHmacHeaders } from "@/lib/hmac";
import {
  decryptPayload,
  encryptPayload,
  isPayloadEncryptionEnabled,
  shouldDecryptPayload,
} from "@/lib/payload-encryption";
import { logApiResponse } from "@/lib/api-debug";
import { getStoredTokens } from "@/lib/auth-storage";
import { env } from "@/lib/env";
import { notifyPostRequestSuccess } from "./post-toast";

function getApiBaseUrl(): string {
  return env.NEXT_PUBLIC_API_URL.replace(/\/$/, "");
}


function resolveApiPath(config: InternalAxiosRequestConfig): string {
  const base = config.baseURL ?? getApiBaseUrl();
  const url = new URL(config.url ?? "", base);
  let pathname = url.pathname;

  const basePath = new URL(base.endsWith("/") ? base : `${base}/`).pathname.replace(
    /\/$/,
    "",
  );

  if (basePath && basePath !== "/" && !pathname.startsWith(basePath)) {
    pathname = `${basePath}${pathname}`;
  }

  return pathname.startsWith("/") ? pathname : `/${pathname}`;
}

function serializeBody(data: unknown): string {
  if (data == null) return "";
  if (typeof data === "string") return data;
  return JSON.stringify(data);
}

function shouldEncryptRequest(config: InternalAxiosRequestConfig): boolean {
  if (!isPayloadEncryptionEnabled()) return false;

  const method = (config.method ?? "get").toUpperCase();
  if (["GET", "HEAD", "OPTIONS"].includes(method)) return false;

  return config.data != null && config.data !== "";
}

export async function applyRequestInterceptors(
  config: InternalAxiosRequestConfig,
): Promise<InternalAxiosRequestConfig> {
  const fingerprint = await getDeviceFingerprint();
  config.headers.set("X-Device-Fingerprint", fingerprint);
  config.headers.set("X-Request-Id", crypto.randomUUID());

  const { accessToken } = getStoredTokens();
  if (accessToken && !config.headers.has("Authorization")) {
    config.headers.set("Authorization", `Bearer ${accessToken}`);
  }

  if (shouldEncryptRequest(config)) {
    const plaintext = serializeBody(config.data);
    const encrypted = await encryptPayload(plaintext);
    config.data = encrypted;
    config.headers.set("Content-Type", "application/octet-stream");
    config.headers.set("X-Payload-Encrypted", "1");
    config.headers.set(
      "X-Encryption-Version",
      String(env.NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY_VERSION),
    );
  } else if (isPayloadEncryptionEnabled()) {
    config.headers.set("X-Payload-Encrypted", "1");
  }

  if (isPayloadEncryptionEnabled() && config.responseType == null) {
    config.responseType = "text";
  }

  const body = serializeBody(config.data);
  const hmacHeaders = await buildHmacHeaders(
    config.method?.toUpperCase() ?? "GET",
    resolveApiPath(config),
    body,
  );
  for (const [key, value] of Object.entries(hmacHeaders)) {
    config.headers.set(key, value);
  }

  return config;
}

function tryParseJsonString<T>(value: T): T {
  if (typeof value !== "string" || value.length === 0) {
    return value;
  }

  const trimmed = value.trim();
  if (trimmed[0] !== "{" && trimmed[0] !== "[") {
    return value;
  }

  try {
    return JSON.parse(trimmed) as T;
  } catch {
    return value;
  }
}

async function normalizeResponseData<T>(
  response: AxiosResponse<T>,
): Promise<AxiosResponse<T>> {
  const raw = response.data;

  if (shouldDecryptPayload(response.headers, raw)) {
    const plaintext = await decryptPayload(raw);
    response.data = JSON.parse(plaintext) as T;
    return response;
  }

  response.data = tryParseJsonString(raw);
  return response;
}

export async function applyResponseSuccessInterceptor<T>(
  response: AxiosResponse<T>,
): Promise<AxiosResponse<T>> {
  const normalized = await normalizeResponseData(response);
  logApiResponse(normalized);
  notifyPostRequestSuccess(normalized);
  return normalized;
}

export async function decryptErrorResponse(
  error: AxiosError,
): Promise<AxiosError> {
  const response = error.response;
  if (!response) {
    return error;
  }

  const raw = response.data;
  if (!shouldDecryptPayload(response.headers, raw)) {
    return error;
  }

  try {
    const plaintext = await decryptPayload(raw);
    response.data = JSON.parse(plaintext);
  } catch {
    response.data = {
      message: "Unable to read the error response from the server.",
    };
  }

  return error;
}

export function normalizeErrorResponseData(error: AxiosError): AxiosError {
  const response = error.response;
  if (!response || typeof response.data !== "string") {
    return error;
  }

  response.data = tryParseJsonString(response.data);
  return error;
}
