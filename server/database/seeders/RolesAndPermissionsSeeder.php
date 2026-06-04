<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    private const GUARD = 'api';

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'shipments.view',
            'shipments.create',
            'shipments.update',
            'shipments.delete',
            'trucks.view',
            'trucks.create',
            'trucks.update',
            'trucks.delete',
            'payments.view',
            'payments.create',
            'payments.update',
            'tracking.view',
            'tracking.create',
            'users.manage',
            'audit.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, self::GUARD);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $allPermissionModels = Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', $permissions)
            ->get();

        Role::findOrCreate('super_admin', self::GUARD)
            ->syncPermissions($allPermissionModels);

        $rolePermissions = [
            'admin' => $permissions,
            'operator' => [
                'shipments.view',
                'shipments.create',
                'shipments.update',
                'trucks.view',
                'trucks.create',
                'trucks.update',
                'tracking.view',
                'tracking.create',
            ],
            'driver' => [
                'shipments.view',
                'tracking.view',
                'tracking.create',
            ],
            'finance' => [
                'shipments.view',
                'payments.view',
                'payments.create',
                'payments.update',
            ],
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::findOrCreate($roleName, self::GUARD);
            $models = Permission::query()
                ->where('guard_name', self::GUARD)
                ->whereIn('name', $perms)
                ->get();
            $role->syncPermissions($models);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
