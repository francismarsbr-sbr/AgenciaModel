<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\WalletException;
use App\Http\Controllers\Controller;
use App\Models\ManualPaymentReport;
use App\Services\Payments\ManualPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminManualPaymentController extends Controller
{
    public function __construct(protected ManualPaymentService $manualPayments) {}

    public function index(Request $request): JsonResponse
    {
        $query = ManualPaymentReport::with(['user', 'walletTransaction', 'reviewer'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('method')) {
            $query->where('method', $request->string('method'));
        }

        return response()->json($query->paginate(20));
    }

    public function approve(Request $request, ManualPaymentReport $report): JsonResponse
    {
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $approved = $this->manualPayments->approve(
                $report,
                $request->user(),
                $validated['review_notes'] ?? null
            );

            return response()->json([
                'message' => 'Pago aprobado y fondos acreditados en la wallet.',
                'report' => $approved,
            ]);
        } catch (WalletException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function reject(Request $request, ManualPaymentReport $report): JsonResponse
    {
        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $rejected = $this->manualPayments->reject(
                $report,
                $request->user(),
                $validated['review_notes']
            );

            return response()->json([
                'message' => 'Reporte rechazado.',
                'report' => $rejected,
            ]);
        } catch (WalletException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
