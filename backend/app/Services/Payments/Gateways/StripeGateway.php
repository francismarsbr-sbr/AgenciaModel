<?php

namespace App\Services\Payments\Gateways;

use App\Models\User;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

class StripeGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'stripe';
    }

    public function isEnabled(): bool
    {
        return (bool) config('payments.gateways.stripe.enabled')
            && ! empty(config('payments.gateways.stripe.secret_key'));
    }

    public function initiateDeposit(User $user, float $amount, array $context = []): array
    {
        $reference = 'stripe_'.Str::uuid()->toString();
        $currency = config('payments.gateways.stripe.currency', 'usd');

        // Estructura lista para Stripe Checkout / PaymentIntent.
        // Cuando configures STRIPE_SECRET_KEY, reemplaza este stub por la SDK oficial.
        return [
            'reference_id' => $reference,
            'status' => 'pending',
            'payload' => [
                'provider' => 'stripe',
                'mode' => $this->isEnabled() ? 'live_ready' : 'stub',
                'amount' => round($amount, 2),
                'currency' => $currency,
                'customer_email' => $user->email,
                'success_url' => ($context['success_url'] ?? config('app.url')).'/wallet?deposit=success',
                'cancel_url' => ($context['cancel_url'] ?? config('app.url')).'/wallet?deposit=cancel',
                'metadata' => [
                    'user_id' => $user->id,
                    'reference_id' => $reference,
                ],
                'instructions' => 'Crear PaymentIntent/Checkout Session con Stripe SDK usando este reference_id en metadata.',
            ],
        ];
    }

    public function parseWebhook(array $headers, string $rawBody): ?array
    {
        $secret = config('payments.gateways.stripe.webhook_secret');
        $signature = $headers['stripe-signature'] ?? $headers['Stripe-Signature'] ?? null;

        if ($secret && $signature) {
            if (! $this->verifyStripeSignature($rawBody, $signature, $secret)) {
                return null;
            }
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return null;
        }

        $type = $payload['type'] ?? null;
        $object = $payload['data']['object'] ?? [];

        $reference = $object['metadata']['reference_id']
            ?? $object['id']
            ?? null;

        if (! $reference) {
            return null;
        }

        $amount = isset($object['amount_received'])
            ? ((float) $object['amount_received']) / 100
            : (isset($object['amount_total']) ? ((float) $object['amount_total']) / 100 : 0);

        $status = match ($type) {
            'payment_intent.succeeded', 'checkout.session.completed' => 'completed',
            'payment_intent.payment_failed' => 'failed',
            default => 'pending',
        };

        return [
            'reference_id' => $reference,
            'amount' => $amount,
            'status' => $status,
            'raw' => $payload,
        ];
    }

    protected function verifyStripeSignature(string $payload, string $header, string $secret): bool
    {
        // Formato: t=timestamp,v1=signature
        $parts = [];
        foreach (explode(',', $header) as $item) {
            [$k, $v] = array_pad(explode('=', $item, 2), 2, null);
            if ($k && $v) {
                $parts[$k] = $v;
            }
        }

        if (empty($parts['t']) || empty($parts['v1'])) {
            return false;
        }

        $signed = $parts['t'].'.'.$payload;
        $expected = hash_hmac('sha256', $signed, $secret);

        return hash_equals($expected, $parts['v1']);
    }
}
