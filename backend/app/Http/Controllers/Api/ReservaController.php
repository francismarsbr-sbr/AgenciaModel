<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reserva;
use App\Models\Servicio;
use App\Services\Booking\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservaController extends Controller
{
    public function __construct(protected BookingService $bookings) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Reserva::with(['modelo', 'cliente', 'servicio', 'disponibilidad', 'booking']);

        if ($user->isAdmin()) {
            // Admin ve todas las reservas (solo lectura operativa)
        } elseif ($user->isModelo()) {
            $query->where('modelo_id', $user->id);
        } else {
            $query->where('cliente_id', $user->id);
        }

        return response()->json($query->latest('programado_en')->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isModelo()) {
            return response()->json([
                'message' => 'Las modelos no pueden crear reservas.',
            ], 403);
        }

        abort_unless($user->isCliente(), 403);

        $validated = $request->validate([
            'modelo_id' => ['required', 'exists:users,id'],
            'servicio_id' => ['required', 'exists:servicios,id'],
            'disponibilidad_id' => ['nullable', 'exists:disponibilidades,id'],
            'programado_en' => ['required', 'date', 'after:now'],
            'notas' => ['nullable', 'string'],
        ]);

        if ((int) $validated['modelo_id'] === (int) $user->id) {
            return response()->json([
                'message' => 'No puedes reservarte a ti misma.',
            ], 422);
        }

        $servicio = Servicio::findOrFail($validated['servicio_id']);

        $reserva = Reserva::create([
            ...$validated,
            'cliente_id' => $user->id,
            'precio_total' => $servicio->precio_base,
            'estatus' => 'pendiente',
        ]);

        return response()->json($reserva->load(['modelo', 'cliente', 'servicio', 'booking']), 201);
    }

    public function updateStatus(Request $request, Reserva $reserva): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->id === $reserva->modelo_id, 403);

        $validated = $request->validate([
            'estatus' => ['required', 'in:pendiente,confirmada,completada,cancelada'],
        ]);

        if ($validated['estatus'] === 'cancelada' && $reserva->booking) {
            $booking = $reserva->booking;
            if ($booking->status === 'requested' && $booking->funds_held) {
                $this->bookings->cancel($booking, $user, 'Reserva cancelada por la modelo');
            }
        }

        $reserva->update($validated);

        return response()->json($reserva->fresh(['modelo', 'cliente', 'servicio', 'booking']));
    }
}
