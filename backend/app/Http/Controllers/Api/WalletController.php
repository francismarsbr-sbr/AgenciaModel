<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientFundsException;
use App\Exceptions\WalletException;
use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Reserva;
use App\Models\WalletTransaction;
use App\Services\Booking\BookingService;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(
        protected WalletService $wallets,
        protected PaymentGatewayManager $gateways,
        protected BookingService $bookings,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $wallet = $this->wallets->getOrCreateWallet($request->user());

        return response()->json(
            $wallet->load([
                'transactions' => fn ($q) => $q->latest()->limit(10),
                'historiales' => fn ($q) => $q->latest()->limit(10),
            ])
        );
    }

    public function historial(Request $request): JsonResponse
    {
        $transactions = WalletTransaction::where('user_id', $request->user()->id)
            ->with('related')
            ->latest()
            ->paginate(20);

        return response()->json($transactions);
    }

    public function gateways(): JsonResponse
    {
        return response()->json([
            'gateways' => $this->gateways->available(),
            'zelle' => [
                'destination_email' => config('payments.gateways.zelle.destination_email'),
                'destination_name' => config('payments.gateways.zelle.destination_name'),
            ],
            'pago_movil' => [
                'bank' => config('payments.gateways.pago_movil.bank'),
                'phone' => config('payments.gateways.pago_movil.phone'),
                'id_number' => config('payments.gateways.pago_movil.id_number'),
                'account_holder' => config('payments.gateways.pago_movil.account_holder'),
            ],
        ]);
    }

    public function initiateDeposit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'gateway' => ['required', 'string', 'in:stripe,paypal,crypto,zelle,pago_movil'],
            'amount' => ['required', 'numeric', 'min:1'],
            'success_url' => ['nullable', 'url'],
            'cancel_url' => ['nullable', 'url'],
            'asset' => ['nullable', 'string'],
        ]);

        try {
            $gateway = $this->gateways->gateway($validated['gateway']);
            $result = $gateway->initiateDeposit(
                $request->user(),
                (float) $validated['amount'],
                $validated
            );

            $tx = $this->wallets->markPendingDeposit(
                user: $request->user(),
                amount: (float) $validated['amount'],
                gateway: $validated['gateway'],
                referenceId: $result['reference_id'],
                meta: ['initiate_payload' => $result['payload']]
            );

            return response()->json([
                'message' => 'Depósito iniciado',
                'transaction' => $tx,
                'checkout' => $result,
            ], 201);
        } catch (WalletException|\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Fondea escrow para una reserva confirmada (ya no transfiere directo a la modelo).
     */
    public function pagarReserva(Request $request, Reserva $reserva): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->isCliente(), 403);
        abort_unless((int) $reserva->cliente_id === (int) $user->id, 403);

        $validated = $request->validate([
            'tipo' => ['required', 'in:USD,USDT'],
        ]);

        try {
            $booking = $this->bookings->request(
                client: $user,
                model: $reserva->modelo,
                amount: (float) $reserva->precio_total,
                reserva: $reserva,
                currency: $validated['tipo']
            );

            return response()->json([
                'message' => 'Fondos retenidos en escrow. Se liberarán a la modelo al verificar la cita.',
                'booking' => $booking,
                'reserva' => $reserva->fresh(['modelo', 'cliente', 'servicio', 'booking']),
                'wallet' => $this->wallets->getOrCreateWallet($user)->fresh(),
            ], 201);
        } catch (InsufficientFundsException|BookingException|WalletException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
