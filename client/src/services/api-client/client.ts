import axios, {
  type AxiosInstance,
  type AxiosRequestConfig,
} from "axios";
import { env } from "@/lib/env";
import { getDeviceFingerprint } from "@/lib/device-fingerprint";
import { buildHmacHeaders } from "@/lib/hmac";
import {
  decryptPayload,
  encryptPayload,
  isPayloadEncryptionEnabled,
  shouldDecryptPayload,
} from "@/lib/payload-encryption";
import {
  forceAuthLogout,
  getStoredTokens,
  storeTokens,
} from "@/lib/auth-storage";
import type { ApiEnvelope, AuthTokens } from "@/types/api";
import { parseApiError } from "./errors";
import { logApiError } from "@/lib/api-debug";
import { notifyPostRequestError } from "./post-toast";
import {
  applyRequestInterceptors,
  applyResponseSuccessInterceptor,
  decryptErrorResponse,
  normalizeErrorResponseData,
} from "./interceptors";

let refreshPromise: Promise<string | null> | null = null;

function getApiBaseUrl(): string {
  return env.NEXT_PUBLIC_API_URL.replace(/\/$/, "");
}

export const apiClient: AxiosInstance = axios.create({
  baseURL: getApiBaseUrl(),
  headers: {
    Accept: "application/json",
    "Content-Type": "application/json",
  },
  timeout: 30_000,
});

apiClient.interceptors.request.use(applyRequestInterceptors);

async function refreshAccessToken(): Promise<string | null> {
  const { refreshToken } = getStoredTokens();
  if (!refreshToken) return null;

  try {
    const fingerprint = await getDeviceFingerprint();
    const body = { refresh_token: refreshToken };
    const path = "/api/v1/auth/refresh";

    let requestBody: string | Record<string, string> = body;
    const headers: Record<string, string> = {
      Accept: "application/json",
      "X-Device-Fingerprint": fingerprint,
      "Content-Type": "application/json",
    };

    if (isPayloadEncryptionEnabled()) {
      const plaintext = JSON.stringify(body);
      requestBody = await encryptPayload(plaintext);
      headers["Content-Type"] = "application/octet-stream";
      headers["X-Payload-Encrypted"] = "1";
      headers["X-Encryption-Version"] = String(
        env.NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY_VERSION,
      );
    }

    const bodyForHmac =
      typeof requestBody === "string"
        ? requestBody
        : JSON.stringify(requestBody);

    const hmacHeaders = await buildHmacHeaders("POST", path, bodyForHmac);
    Object.assign(headers, hmacHeaders);

    const response = await axios.post<string | ApiEnvelope<AuthTokens>>(
      `${getApiBaseUrl()}${path}`,
      requestBody,
      { headers, responseType: "text" },
    );

    let payload: ApiEnvelope<AuthTokens>;
    const raw = response.data;

    if (shouldDecryptPayload(response.headers, raw)) {
      const plaintext = await decryptPayload(raw);
      payload = JSON.parse(plaintext) as ApiEnvelope<AuthTokens>;
    } else if (typeof raw === "string") {
      payload = JSON.parse(raw) as ApiEnvelope<AuthTokens>;
    } else {
      payload = raw as ApiEnvelope<AuthTokens>;
    }

    const tokens = payload.data;
    storeTokens(tokens);
    return tokens.access_token;
  } catch {
    forceAuthLogout();
    return null;
  }
}

function isUnauthenticatedAuthRoute(url?: string): boolean {
  return Boolean(
    url?.includes("/auth/login") ||
      url?.includes("/auth/refresh") ||
      url?.includes("/auth/register"),
  );
}

async function rejectWithApiError(
  error: Parameters<typeof parseApiError>[0],
  config?: AxiosRequestConfig,
): Promise<never> {
  const apiError = await parseApiError(error);
  notifyPostRequestError(config, apiError);
  return Promise.reject(apiError);
}

apiClient.interceptors.response.use(
  applyResponseSuccessInterceptor,
  async (error) => {
    const decrypted = normalizeErrorResponseData(
      await decryptErrorResponse(error),
    );
    logApiError(
      decrypted.response?.status,
      decrypted.config?.url,
      decrypted.response?.data,
    );
    const original = decrypted.config as AxiosRequestConfig & {
      _retry?: boolean;
    };

    const status = decrypted.response?.status;
    const url = original?.url;

    if (status === 401 && original && !isUnauthenticatedAuthRoute(url)) {
      if (original._retry) {
        forceAuthLogout();
        return rejectWithApiError(decrypted, original);
      }

      const { refreshToken } = getStoredTokens();
      if (!refreshToken) {
        forceAuthLogout();
        return rejectWithApiError(decrypted, original);
      }

      original._retry = true;
      refreshPromise ??= refreshAccessToken();
      const token = await refreshPromise;
      refreshPromise = null;

      if (token) {
        original.headers = {
          ...original.headers,
          Authorization: `Bearer ${token}`,
        };
        return apiClient(original);
      }

      forceAuthLogout();
      return rejectWithApiError(decrypted, original);
    }

    return rejectWithApiError(decrypted, original);
  },
);

export async function apiRequest<T>(
  config: AxiosRequestConfig,
  signal?: AbortSignal,
): Promise<T> {
  const response = await apiClient.request<ApiEnvelope<T> | T>({
    ...config,
    signal,
  });

  const payload = response.data;
  if (
    payload &&
    typeof payload === "object" &&
    "data" in payload &&
    (payload as ApiEnvelope<T>).data !== undefined
  ) {
    return (payload as ApiEnvelope<T>).data;
  }

  return payload as T;
}
