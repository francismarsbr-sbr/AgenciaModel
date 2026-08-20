<?php

namespace App\Http\Controllers\Api;

use App\Events\Video\WebRtcSignal;
use App\Exceptions\VideoSessionException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\VideoSession;
use App\Services\Video\VideoBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VideoSessionController extends Controller
{
    public function __construct(protected VideoBillingService $billing) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = VideoSession::with(['client', 'modelUser'])->latest();

        if ($user->isModelo()) {
            $query->where('model_id', $user->id);
        } elseif ($user->isCliente()) {
            $query->where('client_id', $user->id);
        }

        $items = $query->paginate(20);
        $items->getCollection()->transform(fn (VideoSession $s) => $this->present($s));

        return response()->json($items);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'model_id' => ['required', 'exists:users,id'],
            'rate_per_minute' => ['nullable', 'numeric', 'min:0.5'],
            'prepaid_minutes' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        try {
            $model = User::findOrFail($validated['model_id']);
            $session = $this->billing->schedule(
                $request->user(),
                $model,
                isset($validated['rate_per_minute']) ? (float) $validated['rate_per_minute'] : null,
                $validated['prepaid_minutes'] ?? null
            );

            return response()->json([
                'message' => 'Sesión programada. Al iniciar se retendrá el prepago en tu wallet.',
                'session' => $this->present($session->load(['client', 'modelUser'])),
                'config' => [
                    'prepaid_cost' => round(
                        (float) $session->rate_per_minute * (int) $session->prepaid_minutes,
                        2
                    ),
                ],
            ], 201);
        } catch (VideoSessionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(Request $request, VideoSession $videoSession): JsonResponse
    {
        abort_unless($videoSession->isParticipant($request->user()) || $request->user()->isAdmin(), 403);

        return response()->json($this->present($videoSession->load(['client', 'modelUser', 'transactions'])));
    }

    public function start(Request $request, VideoSession $videoSession): JsonResponse
    {
        try {
            $session = $this->billing->start($videoSession, $request->user());

            return response()->json([
                'message' => 'Videollamada iniciada. Cobro por minuto activo.',
                'session' => $this->present($session),
            ]);
        } catch (VideoSessionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function end(Request $request, VideoSession $videoSession): JsonResponse
    {
        try {
            $session = $this->billing->end($videoSession, $request->user());

            return response()->json([
                'message' => 'Sesión finalizada. Prepago restante liberado a tu wallet.',
                'session' => $this->present($session),
            ]);
        } catch (VideoSessionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function cancel(Request $request, VideoSession $videoSession): JsonResponse
    {
        try {
            $session = $this->billing->cancel($videoSession, $request->user());

            return response()->json([
                'message' => 'Sesión cancelada.',
                'session' => $this->present($session),
            ]);
        } catch (VideoSessionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function tip(Request $request, VideoSession $videoSession): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'message' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $tx = $this->billing->tip(
                $videoSession,
                $request->user(),
                (float) $validated['amount'],
                $validated['message'] ?? null
            );

            return response()->json([
                'message' => 'Propina enviada',
                'transaction' => $tx,
                'session' => $this->present($videoSession->fresh(['client', 'modelUser'])),
            ]);
        } catch (VideoSessionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function react(Request $request, VideoSession $videoSession): JsonResponse
    {
        $validated = $request->validate([
            'emoji' => ['required', 'string', 'max:8'],
        ]);

        try {
            $this->billing->react($videoSession, $request->user(), $validated['emoji']);

            return response()->json(['message' => 'Reacción enviada']);
        } catch (VideoSessionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Señalización WebRTC (offer / answer / ice-candidate).
     */
    public function signal(Request $request, VideoSession $videoSession): JsonResponse
    {
        abort_unless($videoSession->isParticipant($request->user()), 403);

        $validated = $request->validate([
            'type' => ['required', 'in:offer,answer,ice-candidate,hangup'],
            'payload' => ['required', 'array'],
        ]);

        broadcast(new WebRtcSignal(
            $videoSession,
            $request->user(),
            $validated['type'],
            $validated['payload']
        ))->toOthers();

        return response()->json(['ok' => true]);
    }

    /**
     * Latido del cliente: dispara cobro por minuto si corresponde (útil en demo sin scheduler).
     */
    public function heartbeat(Request $request, VideoSession $videoSession): JsonResponse
    {
        abort_unless($videoSession->isParticipant($request->user()), 403);

        $interval = (int) config('video.billing_interval_seconds', 60);
        $session = $videoSession->fresh();

        if (
            $session->isActive()
            && (
                ! $session->last_billed_at
                || $session->last_billed_at->lte(now()->subSeconds($interval))
            )
        ) {
            $session = $this->billing->billMinute($session);
        }

        return response()->json([
            'session' => $this->present($session->fresh(['client', 'modelUser'])),
        ]);
    }

    protected function present(VideoSession $session): array
    {
        $data = $session->toArray();
        $data['model'] = $data['model_user'] ?? null;
        unset($data['model_user']);

        return $data;
    }
}
