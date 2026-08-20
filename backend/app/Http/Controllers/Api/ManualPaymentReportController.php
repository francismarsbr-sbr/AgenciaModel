<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\WalletException;
use App\Http\Controllers\Controller;
use App\Models\ManualPaymentReport;
use App\Services\Payments\ManualPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManualPaymentReportController extends Controller
{
    public function __construct(protected ManualPaymentService $manualPayments) {}

    public function index(Request $request): JsonResponse
    {
        $reports = ManualPaymentReport::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return response()->json($reports);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'method' => ['required', 'in:zelle,pago_movil'],
            'amount' => ['required', 'numeric', 'min:1'],
            'currency' => ['nullable', 'string', 'max:10'],
            'reference_number' => ['required', 'string', 'max:100'],
            'sender_name' => ['nullable', 'string', 'max:150'],
            'sender_phone' => ['nullable', 'string', 'max:40'],
            'sender_bank' => ['nullable', 'string', 'max:100'],
            'destination_phone' => ['nullable', 'string', 'max:40'],
            'destination_bank' => ['nullable', 'string', 'max:100'],
            'destination_id' => ['nullable', 'string', 'max:40'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:5120'],
        ]);

        if ($validated['method'] === 'pago_movil') {
            $request->validate([
                'sender_phone' => ['required', 'string', 'max:40'],
                'sender_bank' => ['required', 'string', 'max:100'],
            ]);
        }

        try {
            $report = $this->manualPayments->report(
                $request->user(),
                $validated,
                $request->file('proof')
            );

            return response()->json([
                'message' => 'Reporte enviado. Un administrador lo revisará antes de acreditar fondos.',
                'report' => $report,
            ], 201);
        } catch (WalletException|\Illuminate\Database\QueryException $e) {
            $message = str_contains($e->getMessage(), 'manual_payment_reports_method_reference_number_unique')
                || str_contains($e->getMessage(), 'Duplicate')
                ? 'Ya existe un reporte con esa referencia para este método.'
                : $e->getMessage();

            return response()->json(['message' => $message], 422);
        }
    }
}
