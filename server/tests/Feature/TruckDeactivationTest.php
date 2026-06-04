<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\TruckStatus;
use App\Models\Organization;
use App\Models\Shipment;
use App\Models\Truck;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ApiTestHelpers;
use Tests\TestCase;

class TruckDeactivationTest extends TestCase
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
    public function it_rejects_deactivating_a_truck_on_an_in_transit_shipment(): void
    {
        $organization = Organization::query()->where('slug', 'demo-freight')->firstOrFail();

        $truck = Truck::query()->create([
            'organization_id' => $organization->id,
            'registration_number' => 'TST-'.uniqid(),
            'capacity_tons' => 20,
            'status' => TruckStatus::Busy,
        ]);

        Shipment::query()->create([
            'organization_id' => $organization->id,
            'truck_id' => $truck->id,
            'reference' => 'REF-'.uniqid(),
            'status' => ShipmentStatus::InTransit,
            'origin_address' => 'Origin',
            'destination_address' => 'Destination',
        ]);

        $this->postJson('/api/v1/trucks/'.$truck->uuid.'/deactivate', [], $this->actingAsDemo('admin'))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Truck '.$truck->registration_number.' cannot be deactivated while it is assigned to a shipment in transit.')
            ->assertJsonPath('truck_uuid', $truck->uuid);

        $this->assertSame(TruckStatus::Busy, $truck->fresh()->status);
    }

    #[Test]
    public function it_allows_deactivating_a_truck_without_in_transit_shipments(): void
    {
        $organization = Organization::query()->where('slug', 'demo-freight')->firstOrFail();

        $truck = Truck::query()->create([
            'organization_id' => $organization->id,
            'registration_number' => 'TST-'.uniqid(),
            'capacity_tons' => 20,
            'status' => TruckStatus::Available,
        ]);

        $this->postJson('/api/v1/trucks/'.$truck->uuid.'/deactivate', [], $this->actingAsDemo('admin'))
            ->assertOk()
            ->assertJsonPath('data.status', TruckStatus::Offline->value);
    }
}
