<?php

declare(strict_types=1);

use App\Http\Controllers\AiAnalysisController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\SessionController;
use App\Http\Controllers\Api\V1\ShipmentController;
use App\Http\Controllers\Api\V1\TrackingController;
use App\Http\Controllers\Api\V1\TruckController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaystackWebhookController;
use Illuminate\Support\Facades\Route;

Route::withoutMiddleware([
    'payload.decrypt',
    'payload.encrypt',
    'hmac.verify',
])->group(function (): void {
    Route::get('health', [HealthController::class, 'index']);
    Route::get('health/database', [HealthController::class, 'database']);
    Route::get('health/redis', [HealthController::class, 'redis']);
    Route::get('health/queue', [HealthController::class, 'queue']);
});

Route::post('webhooks/paystack', [PaystackWebhookController::class, 'handle'])
    ->middleware(['rate.adaptive:payments'])
    ->name('webhooks.paystack');

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->middleware(['device.fingerprint', 'rate.adaptive:auth'])->group(function (): void {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);

        Route::middleware(['auth.jwt'])->group(function (): void {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
            Route::get('email/verify/{hash}', [AuthController::class, 'verifyEmail']);
            Route::post('email/resend', [AuthController::class, 'resendVerificationEmail']);
        });
    });

    Route::middleware(['auth.jwt', 'device.fingerprint'])->group(function (): void {
        Route::get('devices', [DeviceController::class, 'index']);
        Route::post('devices', [DeviceController::class, 'store']);
        Route::delete('devices/{uuid}', [DeviceController::class, 'destroy']);

        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->name('audit-logs.index');

        Route::get('payments', [PaymentController::class, 'globalIndex'])
            ->name('payments.global-index');

        Route::get('sessions', [SessionController::class, 'index']);
        Route::delete('sessions', [SessionController::class, 'destroyAll']);
        Route::delete('sessions/{uuid}', [SessionController::class, 'destroy']);

        Route::apiResource('shipments', ShipmentController::class);

        Route::post('shipments/{shipment}/cancel', [ShipmentController::class, 'cancel'])
            ->name('shipments.cancel');

        Route::post('shipments/{shipment}/assign-truck', [ShipmentController::class, 'assignTruck'])
            ->name('shipments.assign-truck');

        Route::patch('shipments/{shipment}/status', [ShipmentController::class, 'updateStatus'])
            ->name('shipments.update-status');

        Route::get('trucks-available', [TruckController::class, 'available'])
            ->name('trucks.available');

        Route::apiResource('trucks', TruckController::class);

        Route::post('trucks/{truck}/activate', [TruckController::class, 'activate'])
            ->name('trucks.activate');

        Route::post('trucks/{truck}/deactivate', [TruckController::class, 'deactivate'])
            ->name('trucks.deactivate');

        Route::prefix('shipments/{shipment}')->group(function (): void {
            Route::post('tracking/location', [TrackingController::class, 'recordLocation'])
                ->name('tracking.location');

            Route::patch('tracking/status', [TrackingController::class, 'updateStatus'])
                ->name('tracking.status');

            Route::get('tracking/history', [TrackingController::class, 'history'])
                ->name('tracking.history');

            Route::get('tracking/live', [TrackingController::class, 'live'])
                ->name('tracking.live');

            Route::post('payments/initiate', [PaymentController::class, 'initiate'])
                ->middleware(['rate.adaptive:payments'])
                ->name('payments.initiate');

            Route::get('payments', [PaymentController::class, 'index'])
                ->name('payments.index');

            Route::post('ai/analyze', [AiAnalysisController::class, 'analyze'])
                ->name('ai.analyze');

            Route::get('ai/analysis', [AiAnalysisController::class, 'latest'])
                ->name('ai.analysis.latest');
        });

        Route::get('payments/{payment}', [PaymentController::class, 'show'])
            ->name('payments.show');

        Route::post('payments/{payment}/verify', [PaymentController::class, 'verify'])
            ->middleware(['rate.adaptive:payments'])
            ->name('payments.verify');
    });
});
