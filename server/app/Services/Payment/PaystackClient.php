<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Exceptions\Payment\PaymentGatewayException;
use App\Exceptions\Payment\PaymentProviderUnavailableException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class PaystackClient
{
    public function assertConfigured(): void
    {
        $secret = config('services.paystack.secret_key');

        if (! is_string($secret) || $secret === '') {
            throw new PaymentProviderUnavailableException;
        }
    }

    public function initializeTransaction(array $payload): array
    {
        // Validate required fields
        if (empty($payload['email'])) {
            throw new PaymentGatewayException('Email is required for payment initialization.');
        }

        if (empty($payload['amount']) || !is_numeric($payload['amount']) || $payload['amount'] < 1) {
            throw new PaymentGatewayException('Valid amount is required for payment initialization.');
        }

        \Log::info('Initializing Paystack transaction', [
            'payload' => $payload,
        ]);

        try {
            $response = $this->client()->post('/transaction/initialize', $payload);

            \Log::info('Paystack transaction initialization response', [
                'status' => $response->status(),
                'successful' => $response->successful(),
            ]);

            return $this->parseResponse($response);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            \Log::error('Failed to connect to Paystack API', [
                'message' => $e->getMessage(),
                'payload' => $payload,
            ]);

            throw new PaymentGatewayException(
                message: 'Unable to connect to payment provider. Please try again later.',
            );
        }
    }

    public function verifyTransaction(string $reference): array
    {
        $response = $this->client()->get('/transaction/verify/'.urlencode($reference));

        return $this->parseResponse($response);
    }

    public function listTransactions(array $query = []): array
    {
        $response = $this->client()->get('/transaction', $query);

        return $this->parseResponse($response);
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $secret = config('services.paystack.webhook_secret');

        if (! is_string($secret) || $secret === '') {
            $secret = config('services.paystack.secret_key');
        }

        if (! is_string($secret) || $secret === '') {
            return false;
        }

        $expected = hash_hmac('sha512', $payload, $secret);

        return hash_equals($expected, $signature);
    }

    private function client(): PendingRequest
    {
        $this->assertConfigured();

        $secret = config('services.paystack.secret_key');

        return Http::baseUrl(rtrim((string) config('services.paystack.base_url'), '/'))
            ->withToken($secret)
            ->acceptJson()
            ->asJson()
            ->timeout(30);
    }

    /**
     * @return array<string, mixed>
     */
    private function parseResponse(Response $response): array
    {
        $body = $response->json();

        if (! is_array($body)) {
            \Log::error('Paystack API returned non-JSON response', [
                'status' => $response->status(),
                'body' => $response->body(),
                'headers' => $response->headers(),
            ]);

            throw new PaymentGatewayException(
                message: 'The payment provider returned an invalid response.',
            );
        }

        if (! $response->successful() || ($body['status'] ?? false) !== true) {
            $providerMessage = is_string($body['message'] ?? null) ? $body['message'] : null;

            \Log::error('Paystack API request failed', [
                'http_status' => $response->status(),
                'paystack_status' => $body['status'] ?? 'unknown',
                'paystack_message' => $providerMessage,
                'full_response' => $body,
            ]);

            throw new PaymentGatewayException(
                message: $providerMessage 
                    ? "Payment failed: {$providerMessage}" 
                    : 'The payment provider could not process this request. Please try again.',
                providerMessage: $providerMessage,
            );
        }

        return $body;
    }
}
