<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ApiTestHelpers;
use Tests\TestCase;

class AuditLogTest extends TestCase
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
    public function it_creates_audit_log_when_shipment_is_created(): void
    {
        $before = AuditLog::query()->count();

        $this->postJson('/api/v1/shipments', [
            'origin_address' => 'Port Harcourt',
            'destination_address' => 'Kano',
            'cargo_weight_tons' => 8,
        ], $this->actingAsDemo('operator'))->assertCreated();

        $this->assertGreaterThan($before, AuditLog::query()->count());
    }

    #[Test]
    public function it_prevents_audit_log_updates(): void
    {
        $this->postJson('/api/v1/shipments', [
            'origin_address' => 'A',
            'destination_address' => 'B',
        ], $this->actingAsDemo('operator'));

        $log = AuditLog::query()->first();
        $this->assertNotNull($log);

        $this->assertFalse($log->update(['action' => 'tampered']));
    }
}
