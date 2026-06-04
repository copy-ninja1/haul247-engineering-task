import { env } from "@/lib/env";

export async function buildHmacHeaders(
  method: string,
  path: string,
  body: string,
): Promise<Record<string, string>> {
  if (!env.NEXT_PUBLIC_HMAC_ENABLED || !env.NEXT_PUBLIC_HMAC_SECRET) {
    return {};
  }

  const timestamp = Math.floor(Date.now() / 1000).toString();
  const nonce = crypto.randomUUID();
  const payload = `${method.toUpperCase()}\n${path}\n${timestamp}\n${nonce}\n${body}`;

  const key = await crypto.subtle.importKey(
    "raw",
    new TextEncoder().encode(env.NEXT_PUBLIC_HMAC_SECRET),
    { name: "HMAC", hash: "SHA-256" },
    false,
    ["sign"],
  );

  const signature = await crypto.subtle.sign(
    "HMAC",
    key,
    new TextEncoder().encode(payload),
  );

  const hex = Array.from(new Uint8Array(signature))
    .map((b) => b.toString(16).padStart(2, "0"))
    .join("");

  return {
    "X-Signature": hex,
    "X-Timestamp": timestamp,
    "X-Nonce": nonce,
  };
}
