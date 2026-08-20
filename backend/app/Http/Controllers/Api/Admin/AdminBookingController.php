<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Booking\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * El admin solo interviene en disputas de escrow, no en pagos normales cliente↔modelo.
 */
class AdminBookingController extends Controller
{
    public function __construct(protected BookingService $bookings) {}

    public function index(Request $request): JsonResponse
    {
        $query = Booking::with(['client', 'modelUser', 'reserva.servicio', 'disputeResolver'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        } else {
            $query->where('status', Booking::STATUS_DISPUTED);
        }

        $paginator = $query->paginate(20);
        $paginator->getCollection()->transform(function (Booking $b) {
            $data = $b->toArray();
            $data['model'] = $data['model_user'] ?? null;
            unset($data['model_user']);

            return $data;
        });

        return response()->json($paginator);
    }

    public function resolve(Request $request, Booking $booking): JsonResponse
    {
        $validated = $request->validate([
            'resolution' => ['required', 'in:refund_client,release_model'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $updated = $this->bookings->resolveDispute(
                $booking,
                $request->user(),
                $validated['resolution'],
                $validated['notes'] ?? null
            );

            $msg = $validated['resolution'] === 'refund_client'
                ? 'Disputa resuelta: fondos devueltos al cliente.'
                : 'Disputa resuelta: fondos liberados a la modelo.';

            return response()->json([
                'message' => $msg,
                'booking' => $updated,
            ]);
        } catch (BookingException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
