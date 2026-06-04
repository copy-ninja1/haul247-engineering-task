import { apiRequest } from "@/services/api-client/client";
import type { AuthTokens, User } from "@/types/api";

export type LoginPayload = {
  email: string;
  password: string;
};

export type RegisterPayload = {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
  organization_uuid?: string;
};

export async function login(
  payload: LoginPayload,
  signal?: AbortSignal,
): Promise<AuthTokens> {
  return apiRequest<AuthTokens>(
    { method: "POST", url: "/v1/auth/login", data: payload },
    signal,
  );
}

export async function register(
  payload: RegisterPayload,
  signal?: AbortSignal,
): Promise<AuthTokens> {
  return apiRequest<AuthTokens>(
    { method: "POST", url: "/v1/auth/register", data: payload },
    signal,
  );
}

export async function logout(signal?: AbortSignal): Promise<void> {
  await apiRequest<{ message: string }>(
    { method: "POST", url: "/v1/auth/logout" },
    signal,
  );
}

export async function fetchMe(signal?: AbortSignal): Promise<User> {
  return apiRequest<User>({ method: "GET", url: "/v1/auth/me" }, signal);
}
