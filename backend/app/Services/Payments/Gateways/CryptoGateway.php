<?php

namespace App\Services\Payments\Gateways;

use App\Models\User;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

class CryptoGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'crypto';
    }

    public function isEnabled(): bool
    {
        return (bool) config('payments.gateways.crypto.enabled');
    }

    public function initiateDeposit(User $user, float $amount, array $context = []): array
    {
        $reference = 'crypto_'.Str::uuid()->toString();
        $asset = $context['asset'] ?? 'USDT';

        return [
            'reference_id' => $reference,
            'status' => 'pending',
            'payload' => [
                'provider' => config('payments.gateways.crypto.provider', 'binance_pay'),
                'asset' => $asset,
                'amount' => round($amount, 8),
                'wallet_hint' => $user->wallet?->wallet_address,
                'accepted_assets' => config('payments.gateways.crypto.accepted_assets', ['USDT', 'BTC']),
                'instructions' => 'Integrar Binance Pay / procesador crypto. Al confirmar, webhook acredita USD/USDT en wallet.',
            ],
        ];
    }

    public function parseWebhook(array $headers, string $rawBody): ?array
    {
        $secret = config('payments.gateways.crypto.webhook_secret');
        $signature = $headers['x-crypto-signature'] ?? $headers['X-Crypto-Signature'] ?? null;

        if ($secret && $signature) {
            $expected = hash_hmac('sha256', $rawBody, $secret);
            if (! hash_equals($expected, $signature)) {
                return null;
            }
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return null;
        }

        return [
            'reference_id' => $payload['reference_id'] ?? $payload['merchantTradeNo'] ?? null,
            'amount' => (float) ($payload['amount'] ?? 0),
            'status' => ($payload['status'] ?? '') === 'SUCCESS' ? 'completed' : 'pending',
            'raw' => $payload,
        ];
    }
}
