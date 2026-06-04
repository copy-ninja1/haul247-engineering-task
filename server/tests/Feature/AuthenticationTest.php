<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ApiTestHelpers;
use Tests\TestCase;

class AuthenticationTest extends TestCase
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
    public function it_registers_a_user_with_uuid(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $this->apiHeaders());

        $response->assertCreated();
        $this->assertValidUuid($response->json('data.user.uuid'));

        $user = User::query()->where('email', 'newuser@example.com')->first();
        $this->assertValidUuid($user?->uuid);
    }

    #[Test]
    public function it_logs_in_and_returns_tokens(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin1000@gmail.com',
            'password' => 'password',
        ], $this->apiHeaders());

        $response->assertOk();
        $this->assertNotEmpty($response->json('data.access_token'));
        $this->assertNotEmpty($response->json('data.refresh_token'));
    }

    #[Test]
    public function it_rotates_refresh_token_on_refresh(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin1000@gmail.com',
            'password' => 'password',
        ], $this->apiHeaders())->assertOk();

        $oldRefresh = $login->json('data.refresh_token');

        $refresh = $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $oldRefresh,
        ], $this->apiHeaders());

        $refresh->assertOk();
        $this->assertNotSame($oldRefresh, $refresh->json('data.refresh_token'));
    }

    #[Test]
    public function it_requires_device_fingerprint_header(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin1000@gmail.com',
            'password' => 'password',
        ])->assertStatus(400);
    }
}
