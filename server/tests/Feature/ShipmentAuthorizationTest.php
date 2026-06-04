<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Organization;
use App\Models\Shipment;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ApiTestHelpers;
use Tests\TestCase;

class ShipmentAuthorizationTest extends TestCase
{
    use ApiTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DemoDataSeeder::class);
    }

    #[Test]
    public function it_denies_cross_organization_shipment_access(): void
    {
        $otherOrg = Organization::query()->create([
            'name' => 'Rival Logistics',
            'slug' => 'rival-'.uniqid(),
        ]);

        $shipment = Shipment::query()->create([
            'organization_id' => $otherOrg->id,
            'reference' => 'REF-'.uniqid(),
            'status' => ShipmentStatus::Draft,
            'origin_address' => 'A',
            'destination_address' => 'B',
        ]);

        $this->getJson('/api/v1/shipments/'.$shipment->uuid, $this->actingAsDemo('operator'))
            ->assertForbidden();
    }

    #[Test]
    public function it_allows_operator_to_create_shipment(): void
    {
        $response = $this->postJson('/api/v1/shipments', [
            'origin_address' => 'Lagos Port',
            'destination_address' => 'Abuja Depot',
            'cargo_weight_tons' => 12.5,
        ], $this->actingAsDemo('operator'));

        $response->assertCreated();
        $this->assertValidUuid($response->json('data.uuid'));
        $this->assertSame('DRAFT', $response->json('data.status'));
    }
}
