import type { AuthTokens } from "@/types/api";

const ACCESS_KEY = "freight_access_token";
const REFRESH_KEY = "freight_refresh_token";
const EXPIRES_KEY = "freight_token_expires_at";
const AUTH_COOKIE = "freight_auth";

export function getStoredTokens(): {
  accessToken: string | null;
  refreshToken: string | null;
  expiresAt: number | null;
} {
  if (typeof window === "undefined") {
    return { accessToken: null, refreshToken: null, expiresAt: null };
  }
  const expiresRaw = sessionStorage.getItem(EXPIRES_KEY);
  return {
    accessToken: sessionStorage.getItem(ACCESS_KEY),
    refreshToken: sessionStorage.getItem(REFRESH_KEY),
    expiresAt: expiresRaw ? Number(expiresRaw) : null,
  };
}

export function storeTokens(tokens: AuthTokens): void {
  sessionStorage.setItem(ACCESS_KEY, tokens.access_token);
  if (tokens.refresh_token) {
    sessionStorage.setItem(REFRESH_KEY, tokens.refresh_token);
  }
  const expiresAt = Date.now() + tokens.expires_in * 1000;
  sessionStorage.setItem(EXPIRES_KEY, String(expiresAt));
  document.cookie = `${AUTH_COOKIE}=1; path=/; max-age=${tokens.expires_in}; SameSite=Lax`;
}

export function clearTokens(): void {
  sessionStorage.removeItem(ACCESS_KEY);
  sessionStorage.removeItem(REFRESH_KEY);
  sessionStorage.removeItem(EXPIRES_KEY);
  document.cookie = `${AUTH_COOKIE}=; path=/; max-age=0`;
}

/** Clears session and sends the user to login (client-only). */
export function forceAuthLogout(): void {
  clearTokens();
  if (typeof window === "undefined") return;
  if (!window.location.pathname.startsWith("/login")) {
    window.location.replace("/login");
  }
}

export function isAuthenticatedCookie(): boolean {
  if (typeof document === "undefined") return false;
  return document.cookie.includes(`${AUTH_COOKIE}=1`);
}
