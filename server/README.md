# Freight Booking Platform API

Production-grade logistics freight booking API built with **Laravel 13**, **PHP 8.4+**, **MySQL**, and **Redis**. API-only - no frontend.

## Architecture

### Layering (Service → Repository)

```
HTTP Controller → Form Request → Service → Repository Interface → Eloquent Repository → MySQL
                      ↓
                 Policy / AuthorizationService (BOLA)
                      ↓
                 Events / Jobs / AuditLogService
```

- **Controllers** never call Eloquent directly.
- **Services** own business rules, transactions, and authorization assertions.
- **Repositories** are the only layer that executes persistence queries.

### Dual identifiers (`id` + `uuid`)

| Layer | Identifier |
|-------|------------|
| Database PK & foreign keys | `id` (bigint) |
| API routes, JSON, JWT claims, audit `resource_uuid` | `uuid` only |

Models use the `HasUuid` trait; route model binding resolves `{shipment}`, `{truck}`, etc. by `uuid`.

## Security design

| Control | Implementation |
|---------|----------------|
| BOLA | Laravel Policies + `AuthorizationService` in every service method |
| RBAC | Spatie permissions (`api` guard), roles: `super_admin`, `admin`, `operator`, `driver`, `finance` |
| Auth | JWT access (15 min) + DB-backed refresh token rotation |
| Payload encryption | AES-256-GCM middleware (`X-Payload-Encrypted`) |
| Request HMAC | `HMAC_VERIFICATION_ENABLED` - HMAC-SHA256 + nonce + timestamp (see below) |
| Rate limiting | Redis adaptive limiters: `auth`, `api`, `fingerprint`, `payments`, `tracking` |
| Webhooks | Paystack HMAC-SHA512 + idempotency keys |
| Audit | Immutable `audit_logs` (no update/delete) |
| Headers | HSTS, CSP, X-Frame-Options, etc. |

### Threat model (summary)

| Threat | Mitigation |
|--------|------------|
| IDOR / BOLA | Org-scoped policies; UUIDs non-enumerable |
| Token theft | Short JWT TTL, refresh rotation, reuse detection revokes family |
| Replay | Nonce store + timestamp window (`HMAC_VERIFICATION_ENABLED`) |
| Request tampering | HMAC-SHA256 signature over method, path, body, timestamp, and nonce |
| Webhook spoofing | Paystack HMAC verification, idempotent processing |
| Data exposure | No numeric `id` in API; optional payload encryption |

### Request HMAC (`HMAC_VERIFICATION_ENABLED`)

Controlled by `HMAC_VERIFICATION_ENABLED` (default `false` in `.env.example` and Docker Compose).

When `true`, `HmacVerificationMiddleware` validates every API request before it reaches controllers:

1. Client sends `X-Signature`, `X-Timestamp`, and `X-Nonce` alongside the request body.
2. Server recomputes `HMAC-SHA256(method + path + timestamp + nonce + body, secret)` and compares with `hash_equals`.
3. Timestamp must fall within the configured skew window (default 300s).
4. Nonce is consumed once from the database - a duplicate nonce is rejected (replay protection).

**Why enable it:** JWT authentication alone does not guarantee request integrity or prevent captured requests from being replayed. HMAC closes that gap for API clients (the Next.js dashboard signs requests when `NEXT_PUBLIC_HMAC_ENABLED=true` and `NEXT_PUBLIC_HMAC_SECRET` matches `API_HMAC_SECRET`).

**Why disabled by default locally:** Signing adds setup friction for reviewers cloning the repo. Docker and default `.env` values keep HMAC off so the dashboard works out of the box; enable both server and client flags for production-like testing.

## Requirements

- PHP 8.4+ with extensions: `pdo_mysql`, `redis`, `mbstring`, `openssl`, `sodium`, `xml`, `dom`, `curl`
- MySQL 8+
- Redis 7+
- Composer 2.x

## Setup

### Docker (recommended)

Requires Docker and Docker Compose.

```bash
cd server
docker compose up --build
```

| Service | URL |
|---------|-----|
| API | http://localhost:8000 |
| OpenAPI | http://localhost:8000/docs/api |
| MySQL (host) | `localhost:3307` - db `freight_api`, user `freight` / `freight` |
| Redis (host) | `localhost:6379` |

The stack runs **PHP 8.4**, MySQL 8, Redis 7, and a Horizon worker. Migrations and demo seeders run on first `app` startup. Payload encryption and HMAC are disabled in Compose for easier local review (see `docker-compose.yml` `environment` block).

### Native (host PHP 8.4+)

```bash
cd server
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret

# Configure MySQL in .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_DATABASE=freight_api
# DB_USERNAME=...
# DB_PASSWORD=...

php artisan migrate --seed
php artisan serve          # http://127.0.0.1:8000
php artisan horizon        # queue workers (separate terminal)
```

### Using LAMPP (XAMPP for Linux)

LAMPP provides MySQL/phpMyAdmin; this app needs **PHP 8.4+** (LAMPP’s bundled PHP 8.2 is too old).

- **MySQL:** LAMPP (`/opt/lampp`)
- **Artisan / API:** system PHP - `php8.4 artisan serve`

Quick helper: `./lampp.sh serve`

### Demo users (password: `password`)

| Email | Role |
|-------|------|
| admin1000@gmail.com | admin |
| operator@gmail.com | operator |
| driver@gmail.com | driver |
| finance@gmail.com | finance |

### Required headers

```
Accept: application/json
X-Device-Fingerprint: <stable-device-id-min-16-chars>
Authorization: Bearer <access_token>   # protected routes
```

## API documentation

OpenAPI UI (Scramble): **`/docs/api`**

## Key endpoints

| Area | Prefix |
|------|--------|
| Health | `GET /api/health`, `/api/health/database`, `/api/health/redis`, `/api/health/queue` |
| Auth | `POST /api/v1/auth/{register,login,refresh,logout,...}` |
| Shipments | ` /api/v1/shipments` |
| Trucks | `/api/v1/trucks` |
| Tracking | `/api/v1/shipments/{uuid}/tracking/*` |
| Payments | `/api/v1/shipments/{uuid}/payments/*`, `POST /api/webhooks/paystack` |
| AI | `/api/v1/shipments/{uuid}/ai/*` |

## Environment variables

See [`.env.example`](.env.example) for:

- `JWT_*`, `PAYSTACK_*`, `OPENAI_API_KEY`, `OPENAI_MOCK`
- `HMAC_VERIFICATION_ENABLED`, `API_HMAC_SECRET`, `REQUEST_NONCE_TTL`
- `PAYLOAD_ENCRYPTION_*`
- `REDIS_*`, `QUEUE_CONNECTION=redis`

## Testing

```bash
./vendor/bin/phpunit
# or
php artisan test
```

Requires `pdo_sqlite` or MySQL for feature tests (`RefreshDatabase`).

Test suites cover: auth/refresh rotation, BOLA, UUID binding, encryption, webhooks, audit immutability, status transitions.

## Tradeoffs

| Decision | Rationale | Cost |
|----------|-----------|------|
| JWT + DB refresh | Rotation & revocation | More complexity than Sanctum |
| bigint + uuid | Fast joins + opaque public IDs | Extra column discipline |
| Application-layer encryption | Defense beyond TLS | Client SDK burden |
| Service-Repository | Testability & clean boundaries | More boilerplate |

## Future improvements

- MFA for suspicious logins
- Partitioning for tracking/audit tables
- Geo-fencing on tracking updates
- Event streaming (Kafka) for analytics
