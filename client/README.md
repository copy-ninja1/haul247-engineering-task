# Freight Ops - Next.js Client

Logistics operations frontend for the Freight Booking Platform API.

## Stack

- Next.js 16 (App Router), React 19, TypeScript
- HeroUI, Tailwind CSS v4, next-themes
- TanStack Query, Axios, Jotai, React Hook Form, Zod
- Recharts, Mapbox GL, Framer Motion

## Setup

```bash
cd client
pnpm install
cp .env.local.example .env.local
# Start API: cd ../server && php artisan serve
pnpm dev
```

Open [http://localhost:3000](http://localhost:3000). Use **demo accounts** on the login page (recommended: `operator@gmail.com` / `password`). The dashboard includes a dismissible 2-minute tour and an active bookings table.

## Scripts

| Command | Description |
|---------|-------------|
| `pnpm dev` | Dev server on port 3000 |
| `pnpm build` | Production build |
| `pnpm typecheck` | TypeScript |
| `pnpm generate:api-types` | Pull OpenAPI from running API |

## Environment

- `NEXT_PUBLIC_API_URL` - Laravel API base (default `http://127.0.0.1:8000/api`)
- `NEXT_PUBLIC_MAPBOX_TOKEN` - Mapbox access token
- `NEXT_PUBLIC_DEVICE_FINGERPRINT_SALT` - Stable device ID salt
- `NEXT_PUBLIC_PAYLOAD_ENCRYPTION_ENABLED` - AES-256-GCM request/response bodies (`true`/`false`)
- `NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY` - Must match server `PAYLOAD_ENCRYPTION_KEY_V1` (supports `base64:` prefix)
- `NEXT_PUBLIC_PAYLOAD_ENCRYPTION_KEY_VERSION` - Key version (default `1`)
