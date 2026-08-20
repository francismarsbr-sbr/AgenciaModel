<?php

namespace App\Services\Payments\Gateways;

use App\Models\User;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

/**
 * Pasarela manual: el usuario reporta el pago Zelle y un admin lo aprueba.
 */
class ZelleGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'zelle';
    }

    public function isEnabled(): bool
    {
        return (bool) config('payments.gateways.zelle.enabled', true);
    }

    public function initiateDeposit(User $user, float $amount, array $context = []): array
    {
        $reference = 'zelle_'.Str::uuid()->toString();

        return [
            'reference_id' => $reference,
            'status' => 'awaiting_user_report',
            'payload' => [
                'provider' => 'zelle',
                'amount' => round($amount, 2),
                'currency' => 'USD',
                'destination_email' => config('payments.gateways.zelle.destination_email'),
                'destination_name' => config('payments.gateways.zelle.destination_name'),
                'requires_admin_approval' => true,
                'instructions' => 'Realiza la transferencia Zelle y luego reporta el número de confirmación en el sistema.',
                'next_step' => 'POST /api/v1/wallet/deposits/manual con method=zelle',
            ],
        ];
    }

    public function parseWebhook(array $headers, string $rawBody): ?array
    {
        // Zelle no tiene webhook estándar; el flujo es reporte manual + aprobación admin.
        return null;
    }
}
