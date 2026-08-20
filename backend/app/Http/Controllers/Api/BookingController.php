<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BookingException;
use App\Exceptions\InsufficientFundsException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Reserva;
use App\Services\Booking\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(protected BookingService $bookings) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Booking::with(['client', 'modelUser', 'reserva.servicio'])->latest();

        if ($user->isAdmin()) {
            // Solo lectura/contexto; disputas se resuelven en admin.
        } elseif ($user->isModelo()) {
            $query->where('model_id', $user->id);
        } else {
            $query->where('client_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $paginator = $query->paginate(20);
        $paginator->getCollection()->transform(fn (Booking $b) => $this->present($b, $user));

        return response()->json($paginator);
    }

    public function show(Request $request, Booking $booking): JsonResponse
    {
        $user = $request->user();
        $this->authorizeParticipant($booking, $user);

        $booking->load(['client', 'modelUser', 'reserva.servicio']);

        return response()->json($this->present($booking, $user));
    }

    /**
     * Cliente fondea escrow desde una reserva confirmada.
     */
    public function fundFromReserva(Request $request, Reserva $reserva): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isCliente(), 403);
        abort_unless((int) $reserva->cliente_id === (int) $user->id, 403);

        $validated = $request->validate([
            'currency' => ['nullable', 'in:USD,USDT'],
        ]);

        try {
            $booking = $this->bookings->request(
                client: $user,
                model: $reserva->modelo,
                amount: (float) $reserva->precio_total,
                reserva: $reserva,
                currency: $validated['currency'] ?? 'USD'
            );

            return response()->json([
                'message' => 'Fondos retenidos en escrow. La modelo debe aceptar la solicitud.',
                'booking' => $this->present($booking, $user),
            ], 201);
        } catch (InsufficientFundsException|BookingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function accept(Request $request, Booking $booking): JsonResponse
    {
        try {
            $updated = $this->bookings->accept($booking, $request->user());

            return response()->json([
                'message' => 'Booking aceptado. El cliente te dará el código OTP en la cita.',
                'booking' => $this->present($updated, $request->user()),
            ]);
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->bookings->cancel($booking, $request->user(), $validated['reason'] ?? null);

            return response()->json([
                'message' => 'Booking cancelado. Fondos liberados al cliente si estaban en escrow.',
                'booking' => $this->present($updated, $request->user()),
            ]);
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function markInProgress(Request $request, Booking $booking): JsonResponse
    {
        try {
            $updated = $this->bookings->markInProgress($booking, $request->user());

            return response()->json([
                'message' => 'Servicio marcado en progreso.',
                'booking' => $this->present($updated, $request->user()),
            ]);
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function verify(Request $request, Booking $booking): JsonResponse
    {
        $validated = $request->validate([
            'verification_code' => ['required', 'string', 'min:4', 'max:6'],
        ]);

        try {
            $updated = $this->bookings->verifyAttendance(
                $booking,
                $request->user(),
                $validated['verification_code']
            );

            return response()->json([
                'message' => 'Asistencia verificada. Fondos liberados a la modelo (neto de comisión).',
                'booking' => $this->present($updated, $request->user()),
            ]);
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function dispute(Request $request, Booking $booking): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $updated = $this->bookings->openDispute($booking, $request->user(), $validated['reason']);

            return response()->json([
                'message' => 'Disputa abierta. Un administrador resolverá la retención de fondos.',
                'booking' => $this->present($updated, $request->user()),
            ]);
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    protected function authorizeParticipant(Booking $booking, $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        abort_unless(
            in_array((int) $user->id, [(int) $booking->client_id, (int) $booking->model_id], true),
            403
        );
    }

    /**
     * El OTP solo se expone al cliente (quien lo muestra en la cita).
     */
    protected function present(Booking $booking, $user): array
    {
        $data = $booking->toArray();

        $isClient = (int) $user->id === (int) $booking->client_id;
        if (! $isClient) {
            unset($data['verification_code']);
        }

        // Alias cómodo para el frontend
        $data['model'] = $data['model_user'] ?? null;
        unset($data['model_user']);

        return $data;
    }
}
