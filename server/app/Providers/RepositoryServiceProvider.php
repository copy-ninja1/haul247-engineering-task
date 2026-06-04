<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Repositories\ApiKeyRepositoryInterface;
use App\Contracts\Repositories\AuditLogRepositoryInterface;
use App\Contracts\Repositories\DeviceRepositoryInterface;
use App\Contracts\Repositories\DriverRepositoryInterface;
use App\Contracts\Repositories\NonceRepositoryInterface;
use App\Contracts\Repositories\OrganizationRepositoryInterface;
use App\Contracts\Repositories\PaymentRepositoryInterface;
use App\Contracts\Repositories\RefreshTokenRepositoryInterface;
use App\Contracts\Repositories\SessionRepositoryInterface;
use App\Contracts\Repositories\ShipmentRepositoryInterface;
use App\Contracts\Repositories\TrackingRepositoryInterface;
use App\Contracts\Repositories\TruckRepositoryInterface;
use App\Contracts\Repositories\UserRepositoryInterface;
use App\Repositories\Eloquent\ApiKeyEloquentRepository;
use App\Repositories\Eloquent\AuditLogEloquentRepository;
use App\Repositories\Eloquent\DeviceEloquentRepository;
use App\Repositories\Eloquent\DriverEloquentRepository;
use App\Repositories\Eloquent\NonceEloquentRepository;
use App\Repositories\Eloquent\OrganizationEloquentRepository;
use App\Repositories\Eloquent\PaymentEloquentRepository;
use App\Repositories\Eloquent\RefreshTokenEloquentRepository;
use App\Repositories\Eloquent\SessionEloquentRepository;
use App\Repositories\Eloquent\ShipmentEloquentRepository;
use App\Repositories\Eloquent\TrackingEloquentRepository;
use App\Repositories\Eloquent\TruckEloquentRepository;
use App\Repositories\Eloquent\UserEloquentRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        UserRepositoryInterface::class => UserEloquentRepository::class,
        OrganizationRepositoryInterface::class => OrganizationEloquentRepository::class,
        RefreshTokenRepositoryInterface::class => RefreshTokenEloquentRepository::class,
        DeviceRepositoryInterface::class => DeviceEloquentRepository::class,
        SessionRepositoryInterface::class => SessionEloquentRepository::class,
        DriverRepositoryInterface::class => DriverEloquentRepository::class,
        ShipmentRepositoryInterface::class => ShipmentEloquentRepository::class,
        TruckRepositoryInterface::class => TruckEloquentRepository::class,
        TrackingRepositoryInterface::class => TrackingEloquentRepository::class,
        PaymentRepositoryInterface::class => PaymentEloquentRepository::class,
        AuditLogRepositoryInterface::class => AuditLogEloquentRepository::class,
        NonceRepositoryInterface::class => NonceEloquentRepository::class,
        ApiKeyRepositoryInterface::class => ApiKeyEloquentRepository::class,
    ];

    public function register(): void
    {
        foreach ($this->bindings as $abstract => $concrete) {
            $this->app->bind($abstract, $concrete);
        }
    }
}
