<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\RateLimitViolation;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdaptiveRateLimitService
{
    public function __construct(
        private readonly RateLimiter $limiter,
    ) {}

    /**
     * @param  'auth'|'api'|'fingerprint'|'payments'|'tracking'  $limiterName
     */
    public function attempt(Request $request, string $limiterName): ?Response
    {
        $config = config("security.rate_limits.{$limiterName}");

        if (! is_array($config)) {
            return null;
        }

        $maxAttempts = (int) ($config['max_attempts'] ?? 60);
        $decaySeconds = (int) ($config['decay_seconds'] ?? 60);
        $identifier = $this->resolveIdentifier($request, $limiterName);
        $key = "{$limiterName}:{$identifier}";

        $maxAttempts = $this->applyAdaptivePenalty($identifier, $limiterName, $maxAttempts);

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            $this->recordViolation($identifier, $limiterName);

            return response()->json([
                'message' => 'Too many requests.',
                'retry_after' => $this->limiter->availableIn($key),
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $this->limiter->hit($key, $decaySeconds);

        return null;
    }

    public function remaining(Request $request, string $limiterName): int
    {
        $config = config("security.rate_limits.{$limiterName}", []);
        $maxAttempts = (int) ($config['max_attempts'] ?? 60);
        $identifier = $this->resolveIdentifier($request, $limiterName);
        $key = "{$limiterName}:{$identifier}";
        $maxAttempts = $this->applyAdaptivePenalty($identifier, $limiterName, $maxAttempts);

        return $this->limiter->remaining($key, $maxAttempts);
    }

    private function resolveIdentifier(Request $request, string $limiterName): string
    {
        return match ($limiterName) {
            'fingerprint' => (string) ($request->header('X-Device-Fingerprint') ?? $request->ip()),
            'auth' => (string) ($request->input('email') ?? $request->ip()),
            default => (string) ($this->resolveAuthenticatedUserUuid($request) ?? $request->ip()),
        };
    }

    private function resolveAuthenticatedUserUuid(Request $request): ?string
    {
        if ($request->bearerToken() === null) {
            return null;
        }

        return $request->user()?->uuid;
    }

    private function applyAdaptivePenalty(string $identifier, string $limiterName, int $maxAttempts): int
    {
        $threshold = (int) config('security.rate_limits.adaptive.violation_threshold', 3);
        $multiplier = (float) config('security.rate_limits.adaptive.penalty_multiplier', 0.5);
        $minAttempts = (int) config('security.rate_limits.adaptive.min_attempts', 5);

        $violations = RateLimitViolation::query()
            ->where('identifier', $identifier)
            ->where('limiter', $limiterName)
            ->where('window_started_at', '>=', now()->subHour())
            ->sum('violations');

        if ($violations < $threshold) {
            return $maxAttempts;
        }

        return max($minAttempts, (int) floor($maxAttempts * $multiplier));
    }

    private function recordViolation(string $identifier, string $limiterName): void
    {
        $existing = RateLimitViolation::query()
            ->where('identifier', $identifier)
            ->where('limiter', $limiterName)
            ->where('window_started_at', '>=', now()->subMinutes(5))
            ->first();

        if ($existing !== null) {
            $existing->increment('violations');

            return;
        }

        RateLimitViolation::query()->create([
            'identifier' => $identifier,
            'limiter' => $limiterName,
            'violations' => 1,
            'window_started_at' => now(),
        ]);
    }
}
