<?php

namespace App\Services\Payments\Gateways;

use App\Models\User;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

/**
 * Pago Móvil Venezuela — flujo manual con aprobación administrativa.
 */
class PagoMovilGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'pago_movil';
    }

    public function isEnabled(): bool
    {
        return (bool) config('payments.gateways.pago_movil.enabled', true);
    }

    public function initiateDeposit(User $user, float $amount, array $context = []): array
    {
        $reference = 'pm_'.Str::uuid()->toString();
        $cfg = config('payments.gateways.pago_movil');

        return [
            'reference_id' => $reference,
            'status' => 'awaiting_user_report',
            'payload' => [
                'provider' => 'pago_movil',
                'amount' => round($amount, 2),
                'currency' => $cfg['currency'] ?? 'VES',
                'credit_currency' => $cfg['credit_currency'] ?? 'USD',
                'destination' => [
                    'bank' => $cfg['bank'] ?? null,
                    'phone' => $cfg['phone'] ?? null,
                    'id_number' => $cfg['id_number'] ?? null,
                    'account_holder' => $cfg['account_holder'] ?? null,
                ],
                'requires_admin_approval' => true,
                'instructions' => 'Realiza el Pago Móvil a los datos de la agencia y reporta: banco, teléfono, cédula y referencia.',
                'next_step' => 'POST /api/v1/wallet/deposits/manual con method=pago_movil',
            ],
        ];
    }

    public function parseWebhook(array $headers, string $rawBody): ?array
    {
        return null;
    }
}
