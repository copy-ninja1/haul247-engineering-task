<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\UuidUserProvider;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Truck;
use App\Policies\AuditLogPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ShipmentPolicy;
use App\Policies\TrackingPolicy;
use App\Policies\TruckPolicy;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Auth::provider('uuid-eloquent', function ($app, array $config) {
            return new UuidUserProvider(
                $app['hash'],
                $config['model'],
            );
        });

        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Shipment::class, ShipmentPolicy::class);
        Gate::policy(Truck::class, TruckPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);

        $trackingPolicy = TrackingPolicy::class;

        Gate::define('viewHistory', fn (User $user, Shipment $shipment): bool => app($trackingPolicy)->viewHistory($user, $shipment));
        Gate::define('viewLive', fn (User $user, Shipment $shipment): bool => app($trackingPolicy)->viewLive($user, $shipment));
        Gate::define('recordLocation', fn (User $user, Shipment $shipment): bool => app($trackingPolicy)->recordLocation($user, $shipment));
        Gate::define('recordStatusNote', fn (User $user, Shipment $shipment): bool => app($trackingPolicy)->recordStatusNote($user, $shipment));

        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $openApi): void {
                $openApi->secure(
                    SecurityScheme::http('bearer', 'JWT'),
                );
            });
    }
}
