<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Shipment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaystackWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.paystack.webhook_secret' => 'whsec_test_secret']);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    #[Test]
    public function it_rejects_webhook_with_invalid_signature(): void
    {
        $this->postJson('/api/webhooks/paystack', [
            'event' => 'charge.success',
            'data' => ['reference' => 'ref_123'],
        ], ['X-Paystack-Signature' => 'invalid'])->assertUnauthorized();
    }

    #[Test]
    public function it_accepts_webhook_with_valid_signature(): void
    {
        $org = Organization::query()->create(['name' => 'Org', 'slug' => 'org-'.uniqid()]);
        $shipment = Shipment::query()->create([
            'organization_id' => $org->id,
            'reference' => 'SH-'.uniqid(),
            'status' => 'PENDING',
            'origin_address' => 'A',
            'destination_address' => 'B',
        ]);
        Payment::query()->create([
            'shipment_id' => $shipment->id,
            'organization_id' => $org->id,
            'reference' => 'PAY-'.uniqid(),
            'paystack_reference' => 'ref_paystack_1',
            'amount_kobo' => 100000,
            'status' => PaymentStatus::Pending,
        ]);

        $payload = json_encode([
            'event' => 'charge.success',
            'data' => [
                'reference' => 'ref_paystack_1',
                'id' => 999001,
                'amount' => 100000,
            ],
        ], JSON_THROW_ON_ERROR);

        $signature = hash_hmac('sha512', $payload, 'whsec_test_secret');

        $response = $this->call(
            'POST',
            '/api/webhooks/paystack',
            [],
            [],
            [],
            $this->transformHeadersToServerVars([
                'X-Paystack-Signature' => $signature,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
            $payload,
        );

        $this->assertContains($response->getStatusCode(), [200, 202]);
    }
}
