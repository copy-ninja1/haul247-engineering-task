<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ApiTestHelpers;
use Tests\TestCase;

class UuidAndResourceTest extends TestCase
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
    public function it_returns_uuid_not_numeric_id_in_me_response(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin1000@gmail.com',
            'password' => 'password',
        ], $this->apiHeaders())->assertOk();

        $me = $this->getJson('/api/v1/auth/me', [
            'Authorization' => 'Bearer '.$login->json('data.access_token'),
            ...$this->apiHeaders(),
        ]);

        $me->assertOk();
        $this->assertValidUuid($me->json('data.uuid'));
        $this->assertNull($me->json('data.id'));
    }

    #[Test]
    public function it_rejects_numeric_id_in_shipment_routes(): void
    {
        $this->getJson('/api/v1/shipments/1', $this->actingAsDemo('admin'))->assertNotFound();
    }

    #[Test]
    public function it_auto_assigns_uuid_on_organization_create(): void
    {
        $org = Organization::query()->create([
            'name' => 'Acme Logistics',
            'slug' => 'acme-'.uniqid(),
        ]);

        $this->assertValidUuid($org->uuid);
    }
}
