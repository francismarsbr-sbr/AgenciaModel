<?php

namespace App\Services\Payments\Contracts;

use App\Models\User;

interface PaymentGatewayInterface
{
    public function name(): string;

    public function isEnabled(): bool;

    /**
     * Inicia una recarga. Retorna datos para el frontend (checkout URL, client_secret, instrucciones, etc.)
     *
     * @return array{reference_id: string, status: string, payload: array}
     */
    public function initiateDeposit(User $user, float $amount, array $context = []): array;

    /**
     * Verifica un webhook/evento entrante y retorna datos normalizados.
     *
     * @return array{reference_id: string, amount: float, status: string, raw: array}|null
     */
    public function parseWebhook(array $headers, string $rawBody): ?array;
}
