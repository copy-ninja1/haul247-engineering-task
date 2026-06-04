<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Payment;
use App\Models\Shipment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ApiTestHelpers;
use Tests\TestCase;

class PaymentInitiateTest extends TestCase
{
    use ApiTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        config(['services.paystack.secret_key' => null]);
    }

    #[Test]
    public function it_returns_service_unavailable_when_paystack_is_not_configured(): void
    {
        $org = Organization::query()->create(['name' => 'Org', 'slug' => 'org-'.uniqid()]);
        $shipment = Shipment::query()->create([
            'organization_id' => $org->id,
            'reference' => 'SH-'.uniqid(),
            'status' => 'PENDING',
            'origin_address' => 'A',
            'destination_address' => 'B',
        ]);

        $response = $this->postJson(
            '/api/v1/shipments/'.$shipment->uuid.'/payments/initiate',
            ['amount_kobo' => 100_000],
            $this->actingAsDemo('finance'),
        );

        $response
            ->assertStatus(503)
            ->assertJsonPath('message', 'Payments are temporarily unavailable. Please try again later.')
            ->assertJsonPath('reason', 'provider_not_configured');

        $this->assertSame(0, Payment::query()->count());
    }
}
