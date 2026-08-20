<?php

namespace App\Services\Payments\Gateways;

use App\Models\User;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

class PayPalGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'paypal';
    }

    public function isEnabled(): bool
    {
        return (bool) config('payments.gateways.paypal.enabled')
            && ! empty(config('payments.gateways.paypal.client_id'));
    }

    public function initiateDeposit(User $user, float $amount, array $context = []): array
    {
        $reference = 'paypal_'.Str::uuid()->toString();

        return [
            'reference_id' => $reference,
            'status' => 'pending',
            'payload' => [
                'provider' => 'paypal',
                'mode' => config('payments.gateways.paypal.mode', 'sandbox'),
                'amount' => round($amount, 2),
                'currency' => config('payments.gateways.paypal.currency', 'USD'),
                'customer_email' => $user->email,
                'return_url' => $context['success_url'] ?? null,
                'cancel_url' => $context['cancel_url'] ?? null,
                'custom_id' => $reference,
                'instructions' => 'Crear orden PayPal Orders API v2 con custom_id = reference_id.',
            ],
        ];
    }

    public function parseWebhook(array $headers, string $rawBody): ?array
    {
        // En producción valida con PayPal Webhook Verify Signature API usando webhook_id.
        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return null;
        }

        $eventType = $payload['event_type'] ?? null;
        $resource = $payload['resource'] ?? [];

        $reference = $resource['custom_id']
            ?? $resource['purchase_units'][0]['custom_id']
            ?? $resource['id']
            ?? null;

        if (! $reference) {
            return null;
        }

        $amount = (float) (
            $resource['amount']['value']
            ?? $resource['seller_receivable_breakdown']['gross_amount']['value']
            ?? 0
        );

        $status = match ($eventType) {
            'PAYMENT.CAPTURE.COMPLETED', 'CHECKOUT.ORDER.APPROVED' => 'completed',
            'PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED' => 'failed',
            default => 'pending',
        };

        return [
            'reference_id' => $reference,
            'amount' => $amount,
            'status' => $status,
            'raw' => $payload,
        ];
    }
}
