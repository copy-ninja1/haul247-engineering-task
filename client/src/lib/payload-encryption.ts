import { env } from "@/lib/env";

const CIPHER = "AES-GCM";
const IV_LENGTH = 12;
const TAG_LENGTH = 16;

type EncryptedEnvelope = {
  v: number;
  iv: string;
  tag: string;
  data: string;
};

export function isPayloadEncryptionEnabled(): boolean {
  return (
    env.NEXT_PUBLIC_PAYLOAD_ENCRYPTION_ENABLED &&
    env.NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY.length > 0
  );
}

async function resolveKey(version: number): Promise<CryptoKey> {
  const raw =
    version === env.NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY_VERSION
      ? env.NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY
      : "";

  if (!raw) {
    throw new Error(`Encryption key for version ${version} is not configured.`);
  }

  let keyBytes: Uint8Array;
  if (raw.startsWith("base64:")) {
    const decoded = atob(raw.slice(7));
    keyBytes = Uint8Array.from(decoded, (c) => c.charCodeAt(0));
  } else {
    const digest = await crypto.subtle.digest(
      "SHA-256",
      new TextEncoder().encode(raw),
    );
    keyBytes = new Uint8Array(digest);
  }

  if (keyBytes.length !== 32) {
    const digest = await crypto.subtle.digest(
      "SHA-256",
      new TextEncoder().encode(raw),
    );
    keyBytes = new Uint8Array(digest);
  }

  const keyMaterial = new Uint8Array(keyBytes);

  return crypto.subtle.importKey("raw", keyMaterial, { name: CIPHER }, false, [
    "encrypt",
    "decrypt",
  ]);
}

export async function encryptPayload(plaintext: string): Promise<string> {
  const version = env.NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY_VERSION;
  const key = await resolveKey(version);
  const iv = crypto.getRandomValues(new Uint8Array(IV_LENGTH));

  const encoded = new TextEncoder().encode(plaintext);
  const encrypted = await crypto.subtle.encrypt(
    { name: CIPHER, iv, tagLength: TAG_LENGTH * 8 },
    key,
    encoded,
  );

  const bytes = new Uint8Array(encrypted);
  const tag = bytes.slice(bytes.length - TAG_LENGTH);
  const ciphertext = bytes.slice(0, bytes.length - TAG_LENGTH);

  const envelope: EncryptedEnvelope = {
    v: version,
    iv: btoa(String.fromCharCode(...iv)),
    tag: btoa(String.fromCharCode(...tag)),
    data: btoa(String.fromCharCode(...ciphertext)),
  };

  return btoa(JSON.stringify(envelope));
}

export async function decryptPayload(payload: string): Promise<string> {
  const json = atob(payload);
  const envelope = JSON.parse(json) as EncryptedEnvelope;

  if (
    typeof envelope.v !== "number" ||
    typeof envelope.iv !== "string" ||
    typeof envelope.tag !== "string" ||
    typeof envelope.data !== "string"
  ) {
    throw new Error("Invalid encrypted payload envelope.");
  }

  const key = await resolveKey(envelope.v);
  const iv = Uint8Array.from(atob(envelope.iv), (c) => c.charCodeAt(0));
  const tag = Uint8Array.from(atob(envelope.tag), (c) => c.charCodeAt(0));
  const ciphertext = Uint8Array.from(atob(envelope.data), (c) =>
    c.charCodeAt(0),
  );

  const combined = new Uint8Array(ciphertext.length + tag.length);
  combined.set(ciphertext);
  combined.set(tag, ciphertext.length);

  const decrypted = await crypto.subtle.decrypt(
    { name: CIPHER, iv, tagLength: TAG_LENGTH * 8 },
    key,
    combined,
  );

  return new TextDecoder().decode(decrypted);
}

type ResponseHeaders =
  | Record<string, string | undefined>
  | Headers
  | { get?: (name: string) => unknown };

function readResponseHeader(
  headers: ResponseHeaders,
  name: string,
): string | undefined {
  const normalized = name.toLowerCase();

  if (headers instanceof Headers) {
    return headers.get(normalized) ?? undefined;
  }

  if (typeof headers === "object" && headers !== null) {
    const record = headers as Record<string, unknown>;
    if (typeof record.get === "function") {
      const value = record.get(normalized) ?? record.get(name);
      if (typeof value === "string") return value;
    }
    const direct = record[normalized] ?? record[name];
    if (typeof direct === "string") return direct;
  }

  return undefined;
}

export function looksLikeEncryptedPayload(raw: string): boolean {
  if (raw.length < 24) return false;

  try {
    const envelope = JSON.parse(atob(raw)) as unknown;
    return (
      typeof envelope === "object" &&
      envelope !== null &&
      typeof (envelope as EncryptedEnvelope).v === "number" &&
      typeof (envelope as EncryptedEnvelope).iv === "string" &&
      typeof (envelope as EncryptedEnvelope).tag === "string" &&
      typeof (envelope as EncryptedEnvelope).data === "string"
    );
  } catch {
    return false;
  }
}

export function isEncryptedResponse(headers: ResponseHeaders): boolean {
  const value = readResponseHeader(headers, "x-payload-encrypted");
  return value === "1" || value === "true";
}

/** Detect encrypted bodies when CORS hides custom response headers. */
export function shouldDecryptPayload(
  headers: ResponseHeaders,
  raw: unknown,
): raw is string {
  if (typeof raw !== "string" || raw.length === 0) return false;
  if (!isPayloadEncryptionEnabled()) return false;
  return isEncryptedResponse(headers) || looksLikeEncryptedPayload(raw);
}
