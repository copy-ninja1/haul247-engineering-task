<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Contracts\Repositories\DriverRepositoryInterface;
use App\Contracts\Repositories\OrganizationRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(
        OrganizationRepositoryInterface $organizationRepository,
        UserRepositoryInterface $userRepository,
        DriverRepositoryInterface $driverRepository,
    ): void {
        $organization = $organizationRepository->findBySlug('demo-freight')
            ?? $organizationRepository->create([
                'name' => 'Demo Freight Co',
                'slug' => 'demo-freight',
            ]);

        $users = [
            ['name' => 'Admin User', 'email' => 'admin1000@gmail.com', 'role' => 'admin'],
            ['name' => 'Operations Lead', 'email' => 'operator@gmail.com', 'role' => 'operator'],
            ['name' => 'Fleet Driver', 'email' => 'driver@gmail.com', 'role' => 'driver'],
            ['name' => 'Finance Manager', 'email' => 'finance@gmail.com', 'role' => 'finance'],
        ];

        foreach ($users as $spec) {
            $user = $userRepository->findByEmail($spec['email'])
                ?? $this->createUser($organizationRepository, $userRepository, $organization, $spec['name'], $spec['email']);

            $user->syncRoles([$spec['role']]);

            if ($spec['role'] === 'driver') {
                $this->ensureDriverProfile($driverRepository, $organization, $user);
            }
        }
    }

    private function createUser(
        OrganizationRepositoryInterface $organizationRepository,
        UserRepositoryInterface $userRepository,
        Organization $organization,
        string $name,
        string $email,
    ): User {
        $user = $userRepository->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'organization_id' => $organization->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $organizationRepository->attachUser($organization, $user->id);

        return $user;
    }

    private function ensureDriverProfile(
        DriverRepositoryInterface $driverRepository,
        Organization $organization,
        User $user,
    ): void {
        if ($user->driver !== null) {
            return;
        }

        $driverRepository->create([
            'user_id' => $user->id,
            'organization_id' => $organization->id,
            'license_number' => 'DEMO-'.strtoupper(substr($user->uuid, 0, 8)),
            'is_active' => true,
        ]);
    }
}
