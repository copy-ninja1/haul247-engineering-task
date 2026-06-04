import { z } from "zod";

const envSchema = z.object({
  NEXT_PUBLIC_API_URL: z.string().url(),
  NEXT_PUBLIC_MAPBOX_TOKEN: z.string().optional().default(""),
  NEXT_PUBLIC_DEVICE_FINGERPRINT_SALT: z.string().min(8),
  NEXT_PUBLIC_HMAC_ENABLED: z
    .enum(["true", "false"])
    .optional()
    .default("false")
    .transform((v) => v === "true"),
  NEXT_PUBLIC_HMAC_SECRET: z.string().optional().default(""),
  NEXT_PUBLIC_PAYLOAD_ENCRYPTION_ENABLED: z
    .enum(["true", "false"])
    .optional()
    .default("false")
    .transform((v) => v === "true"),
  NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY: z.string().optional().default(""),
  NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY_VERSION: z.coerce
    .number()
    .int()
    .positive()
    .optional()
    .default(1),
});

export const env = envSchema.parse({
  NEXT_PUBLIC_API_URL: process.env.NEXT_PUBLIC_API_URL,
  NEXT_PUBLIC_MAPBOX_TOKEN: process.env.NEXT_PUBLIC_MAPBOX_TOKEN,
  NEXT_PUBLIC_DEVICE_FINGERPRINT_SALT:
    process.env.NEXT_PUBLIC_DEVICE_FINGERPRINT_SALT,
  NEXT_PUBLIC_HMAC_ENABLED: process.env.NEXT_PUBLIC_HMAC_ENABLED,
  NEXT_PUBLIC_HMAC_SECRET: process.env.NEXT_PUBLIC_HMAC_SECRET,
  NEXT_PUBLIC_PAYLOAD_ENCRYPTION_ENABLED:
    process.env.NEXT_PUBLIC_PAYLOAD_ENCRYPTION_ENABLED,
  NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY:
    process.env.NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY,
  NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY_VERSION:
    process.env.NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY_VERSION,
});
