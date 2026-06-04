<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Exceptions\Payment\PaymentGatewayException;
use App\Exceptions\Payment\PaymentNotFoundException;
use App\Exceptions\Payment\PaymentProviderUnavailableException;
use App\Exceptions\Payment\PaymentShipmentMismatchException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final class ApiExceptionRenderer
{
    public static function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        if ($exception instanceof InvalidStatusTransitionException) {
            return self::json(
                $request,
                [
                    'message' => $exception->getMessage(),
                    'from' => $exception->from->value,
                    'to' => $exception->to->value,
                ],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        if ($exception instanceof TruckInTransitException) {
            return self::json(
                $request,
                [
                    'message' => $exception->getMessage(),
                    'truck_uuid' => $exception->truckUuid,
                    'registration_number' => $exception->registrationNumber,
                ],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        if ($exception instanceof BolaDeniedException) {
            return self::json(
                $request,
                [
                    'message' => $exception->getMessage(),
                    'resource_type' => $exception->resourceType,
                    'resource_uuid' => $exception->resourceUuid,
                ],
                Response::HTTP_FORBIDDEN,
            );
        }

        if ($exception instanceof PaymentProviderUnavailableException) {
            self::logPaymentProviderUnavailable($exception, $request);

            $body = [
                'message' => $exception->getMessage(),
                'reason' => $exception->reason,
            ];

            if (config('app.debug')) {
                $body['hint'] = 'Set PAYSTACK_SECRET_KEY in the server environment to enable payments.';
            }

            return self::json($request, $body, Response::HTTP_SERVICE_UNAVAILABLE);
        }

        if ($exception instanceof PaymentGatewayException) {
            self::logServerError($exception, $request);

            $body = ['message' => $exception->getMessage()];

            if ($exception->providerMessage !== null && ! self::looksLikeInternalLeak($exception->providerMessage)) {
                $body['provider_message'] = $exception->providerMessage;
            }

            return self::json($request, $body, Response::HTTP_BAD_GATEWAY);
        }

        if ($exception instanceof PaymentNotFoundException) {
            return self::json(
                $request,
                array_filter([
                    'message' => $exception->getMessage(),
                    'reference' => $exception->reference,
                ]),
                Response::HTTP_NOT_FOUND,
            );
        }

        if ($exception instanceof PaymentShipmentMismatchException) {
            return self::json(
                $request,
                array_filter([
                    'message' => $exception->getMessage(),
                    'shipment_uuid' => $exception->shipmentUuid,
                ]),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        if ($exception instanceof ValidationException) {
            $errors = $exception->errors();

            return self::json(
                $request,
                [
                    'message' => self::validationMessage($errors),
                    'errors' => $errors,
                ],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        if ($exception instanceof AuthenticationException) {
            return self::json(
                $request,
                ['message' => 'Unauthenticated.'],
                Response::HTTP_UNAUTHORIZED,
            );
        }

        if ($exception instanceof AuthorizationException) {
            return self::json(
                $request,
                ['message' => 'You are not authorized to perform this action.'],
                Response::HTTP_FORBIDDEN,
            );
        }

        if ($exception instanceof ModelNotFoundException) {
            return self::json(
                $request,
                ['message' => 'The requested resource was not found.'],
                Response::HTTP_NOT_FOUND,
            );
        }

        if ($exception instanceof NotFoundHttpException) {
            $previous = $exception->getPrevious();

            if ($previous instanceof ModelNotFoundException) {
                return self::json(
                    $request,
                    ['message' => 'The requested resource was not found.'],
                    Response::HTTP_NOT_FOUND,
                );
            }

            return self::json(
                $request,
                ['message' => 'The requested endpoint was not found.'],
                Response::HTTP_NOT_FOUND,
            );
        }

        if ($exception instanceof MethodNotAllowedHttpException) {
            return self::json(
                $request,
                ['message' => 'This HTTP method is not allowed for this endpoint.'],
                Response::HTTP_METHOD_NOT_ALLOWED,
            );
        }

        if ($exception instanceof QueryException) {
            self::logServerError($exception, $request);

            return self::json(
                $request,
                ['message' => self::genericServerMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR,
            );
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $message = $status >= Response::HTTP_INTERNAL_SERVER_ERROR
                ? self::genericServerMessage()
                : self::safeHttpMessage($exception);

            if ($status >= Response::HTTP_INTERNAL_SERVER_ERROR) {
                self::logServerError($exception, $request);
            }

            return self::json($request, ['message' => $message], $status);
        }

        self::logServerError($exception, $request);

        return self::json(
            $request,
            ['message' => self::genericServerMessage()],
            Response::HTTP_INTERNAL_SERVER_ERROR,
        );
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private static function json(Request $request, array $body, int $status): JsonResponse
    {
        $requestId = $request->header('X-Request-Id');

        if (is_string($requestId) && $requestId !== '') {
            $body['request_id'] = $requestId;
        }

        return response()->json($body, $status);
    }

    private static function safeHttpMessage(HttpExceptionInterface $exception): string
    {
        $message = trim($exception->getMessage());

        if ($message === '') {
            return 'The request could not be completed.';
        }

        if (self::looksLikeInternalLeak($message)) {
            return 'The request could not be completed.';
        }

        return $message;
    }

    private static function genericServerMessage(): string
    {
        return 'Something went wrong on our end. Please try again later.';
    }

    /**
     * @param  array<string, array<int, string>>  $errors
     */
    private static function validationMessage(array $errors): string
    {
        $messages = collect($errors)->flatten()->filter()->values();

        if ($messages->isEmpty()) {
            return 'Please check your input and try again.';
        }

        if ($messages->count() === 1) {
            return (string) $messages->first();
        }

        return $messages->take(3)->implode(' ');
    }

    private static function looksLikeInternalLeak(string $message): bool
    {
        $patterns = [
            '/SQLSTATE/i',
            '/Illuminate\\\\/',
            '/vendor\//i',
            '/\.php on line/i',
            '/Connection refused/i',
            '/Access denied for user/i',
            '/Unknown column/i',
            '/Base table or view not found/i',
            '/PDOException/i',
            '/QueryException/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $message) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function logPaymentProviderUnavailable(
        PaymentProviderUnavailableException $exception,
        Request $request,
    ): void {
        Log::warning('Payment provider unavailable', [
            'reason' => $exception->reason,
            'request_id' => $request->header('X-Request-Id'),
            'path' => $request->path(),
            'method' => $request->method(),
        ]);
    }

    private static function logServerError(Throwable $exception, Request $request): void
    {
        Log::error('API exception', [
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
            'request_id' => $request->header('X-Request-Id'),
            'path' => $request->path(),
            'method' => $request->method(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
