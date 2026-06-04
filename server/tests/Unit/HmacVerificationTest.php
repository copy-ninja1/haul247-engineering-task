<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Security\HmacVerificationService;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HmacVerificationTest extends TestCase
{
    #[Test]
    public function it_computes_hmac_signature_for_request(): void
    {
        config([
            'security.hmac.secret' => 'test-secret',
        ]);

        $service = app(HmacVerificationService::class);
        $timestamp = (string) time();
        $nonce = 'nonce-'.uniqid();
        $body = '{"amount":1000}';

        $request = Request::create('/api/v1/payments/initiate', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], $body);
        $request->headers->set('X-Timestamp', $timestamp);
        $request->headers->set('X-Nonce', $nonce);

        $signature = $service->computeSignature($request, $timestamp, $nonce, 'test-secret');

        $this->assertSame(64, strlen($signature));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $signature);
    }

    #[Test]
    public function it_skips_verification_when_disabled(): void
    {
        config(['security.hmac.enabled' => false]);

        $service = app(HmacVerificationService::class);
        $request = Request::create('/api/health', 'GET');

        $this->assertTrue($service->verify($request));
    }
}
