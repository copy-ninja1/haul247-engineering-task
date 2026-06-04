<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Payment\InitiatePaymentRequest;
use App\Http\Requests\Payment\VerifyPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\Shipment;
use App\Services\Payment\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
    ) {}

    public function globalIndex(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Payment::class);

        $user = $request->user();
        $perPage = min((int) $request->query('per_page', 15), 100);

        $paginator = $this->payments->listForOrganization(
            (int) $user->organization_id,
            array_filter([
                'status' => $request->query('status')
                    ? \App\Enums\PaymentStatus::from($request->query('status'))
                    : null,
            ]),
            $perPage,
        );

        return PaymentResource::collection($paginator);
    }

    public function index(Shipment $shipment, Request $request): AnonymousResourceCollection
    {
        $this->authorize('view', $shipment);

        $paginator = $this->payments->listForShipment(
            $shipment,
            min((int) $request->query('per_page', 15), 100),
        );

        return PaymentResource::collection($paginator);
    }

    public function show(Payment $payment): PaymentResource
    {
        $this->authorize('view', $payment);

        return new PaymentResource($payment->load('shipment'));
    }

    public function initiate(InitiatePaymentRequest $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('create', Payment::class);
        $this->authorize('view', $shipment);

        $validated = $request->validated();

        $payment = $this->payments->initiate(
            shipmentUuid: $shipment->uuid,
            amountKobo: (int) $validated['amount_kobo'],
            organizationId: isset($validated['organization_id'])
                ? (int) $validated['organization_id']
                : null,
            options: [
                'email' => $validated['email'] ?? null,
                'callback_url' => $validated['callback_url'] ?? null,
                'metadata' => $validated['metadata'] ?? [],
            ],
        );

        return (new PaymentResource($payment->load('shipment')))
            ->response()
            ->setStatusCode(201);
    }

    public function verify(VerifyPaymentRequest $request, Payment $payment): PaymentResource
    {
        $this->authorize('view', $payment);

        $verified = $this->payments->verify($request->validated('reference'));

        return new PaymentResource($verified->load('shipment'));
    }
}
