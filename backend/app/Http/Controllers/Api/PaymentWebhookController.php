<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WalletTransaction;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function __construct(
        protected PaymentGatewayManager $gateways,
        protected WalletService $wallets,
    ) {}

    public function stripe(Request $request): JsonResponse
    {
        return $this->handle('stripe', $request);
    }

    public function paypal(Request $request): JsonResponse
    {
        return $this->handle('paypal', $request);
    }

    public function crypto(Request $request): JsonResponse
    {
        return $this->handle('crypto', $request);
    }

    protected function handle(string $gatewayName, Request $request): JsonResponse
    {
        try {
            $gateway = $this->gateways->gateway($gatewayName, requireEnabled: false);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $headers = [];
        foreach ($request->headers->all() as $key => $values) {
            $headers[$key] = $values[0] ?? null;
            $headers[strtolower($key)] = $values[0] ?? null;
        }

        $parsed = $gateway->parseWebhook($headers, $request->getContent());

        if ($parsed === null) {
            Log::warning("Webhook {$gatewayName}: firma inválida o payload no usable");

            return response()->json(['message' => 'Webhook inválido'], 400);
        }

        if (($parsed['status'] ?? '') === 'pending') {
            return response()->json(['message' => 'Evento ignorado (pending)']);
        }

        $reference = $parsed['reference_id'] ?? null;
        if (! $reference) {
            return response()->json(['message' => 'Sin reference_id'], 422);
        }

        $tx = WalletTransaction::where('gateway', $gatewayName)
            ->where('reference_id', $reference)
            ->where('type', 'deposit')
            ->first();

        if (! $tx) {
            Log::info("Webhook {$gatewayName}: transacción pendiente no encontrada", compact('reference'));

            return response()->json(['message' => 'Transacción no encontrada'], 404);
        }

        if (($parsed['status'] ?? '') === 'failed') {
            $this->wallets->failPendingDeposit($tx, 'Webhook reportó fallo');

            return response()->json(['message' => 'Depósito marcado como fallido']);
        }

        if (($parsed['amount'] ?? 0) > 0 && abs((float) $parsed['amount'] - (float) $tx->amount) > 0.01) {
            Log::warning("Webhook {$gatewayName}: monto no coincide", [
                'expected' => $tx->amount,
                'received' => $parsed['amount'],
            ]);

            return response()->json(['message' => 'Monto no coincide'], 422);
        }

        $completed = $this->wallets->completePendingDeposit($tx);

        return response()->json([
            'message' => 'Depósito acreditado',
            'transaction_id' => $completed->id,
            'status' => $completed->status,
        ]);
    }
}
