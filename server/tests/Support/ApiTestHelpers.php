<?php

declare(strict_types=1);

namespace Tests\Support;

trait ApiTestHelpers
{
    /**
     * @return array<string, string>
     */
    protected function apiHeaders(string $fingerprint = 'test-device-fingerprint-abc123'): array
    {
        return [
            'Accept' => 'application/json',
            'X-Device-Fingerprint' => $fingerprint,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function actingAsDemo(string $role = 'admin'): array
    {
        $email = match ($role) {
            'operator' => 'operator@gmail.com',
            'driver' => 'driver@gmail.com',
            'finance' => 'finance@gmail.com',
            default => 'admin1000@gmail.com',
        };

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => 'password',
        ], $this->apiHeaders());

        $token = $response->json('data.access_token');

        return [
            'Authorization' => 'Bearer '.$token,
            ...$this->apiHeaders(),
        ];
    }

    protected function assertValidUuid(mixed $value): void
    {
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            (string) $value,
        );
    }
}
