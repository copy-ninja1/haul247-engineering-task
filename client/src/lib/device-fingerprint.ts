import { env } from "@/lib/env";

const STORAGE_KEY = "freight_device_fingerprint";

function fallbackFingerprint(): string {
  const salt = env.NEXT_PUBLIC_DEVICE_FINGERPRINT_SALT;
  const raw = `${salt}-${navigator.userAgent}-${navigator.language}-${screen.width}x${screen.height}`;
  let hash = 0;
  for (let i = 0; i < raw.length; i++) {
    hash = (hash << 5) - hash + raw.charCodeAt(i);
    hash |= 0;
  }
  const base = Math.abs(hash).toString(36).padStart(12, "0");
  return `fp-${base}${base}`.slice(0, 32);
}

export async function getDeviceFingerprint(): Promise<string> {
  if (typeof window === "undefined") {
    return "server-render-placeholder00";
  }

  const existing = localStorage.getItem(STORAGE_KEY);
  if (existing && existing.length >= 16) {
    return existing;
  }

  let fingerprint = fallbackFingerprint();

  if (crypto.subtle) {
    const salt = env.NEXT_PUBLIC_DEVICE_FINGERPRINT_SALT;
    const data = new TextEncoder().encode(
      `${salt}|${navigator.userAgent}|${navigator.language}`,
    );
    const digest = await crypto.subtle.digest("SHA-256", data);
    const hex = Array.from(new Uint8Array(digest))
      .map((b) => b.toString(16).padStart(2, "0"))
      .join("");
    fingerprint = `fp-${hex.slice(0, 48)}`;
  }

  localStorage.setItem(STORAGE_KEY, fingerprint);
  return fingerprint;
}
