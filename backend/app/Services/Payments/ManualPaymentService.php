<?php

namespace App\Services\Payments;

use App\Exceptions\WalletException;
use App\Models\ManualPaymentReport;
use App\Models\User;
use App\Services\Wallet\WalletService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ManualPaymentService
{
    public function __construct(protected WalletService $wallets) {}

    public function report(User $user, array $data, ?UploadedFile $proof = null): ManualPaymentReport
    {
        $method = $data['method'];
        $amount = (float) $data['amount'];

        if ($amount <= 0) {
            throw new WalletException('El monto debe ser mayor a cero.');
        }

        if (! in_array($method, ['zelle', 'pago_movil'], true)) {
            throw new WalletException('Método manual no soportado.');
        }

        return DB::transaction(function () use ($user, $data, $proof, $method, $amount) {
            $wallet = $this->wallets->getOrCreateWallet($user);

            $proofPath = null;
            if ($proof) {
                $proofPath = $proof->store("payment-proofs/{$user->id}", 'public');
            }

            $pendingTx = $this->wallets->markPendingDeposit(
                user: $user,
                amount: $amount,
                gateway: $method,
                referenceId: $method.'_'.$data['reference_number'],
                meta: [
                    'manual' => true,
                    'reference_number' => $data['reference_number'],
                ]
            );

            return ManualPaymentReport::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'method' => $method,
                'amount' => $amount,
                'currency' => $data['currency'] ?? ($method === 'pago_movil'
                    ? config('payments.gateways.pago_movil.credit_currency', 'USD')
                    : 'USD'),
                'reference_number' => $data['reference_number'],
                'sender_name' => $data['sender_name'] ?? $user->name,
                'sender_phone' => $data['sender_phone'] ?? null,
                'sender_bank' => $data['sender_bank'] ?? null,
                'destination_phone' => $data['destination_phone']
                    ?? config('payments.gateways.pago_movil.phone'),
                'destination_bank' => $data['destination_bank']
                    ?? ($method === 'pago_movil'
                        ? config('payments.gateways.pago_movil.bank')
                        : null),
                'destination_id' => $data['destination_id']
                    ?? config('payments.gateways.pago_movil.id_number'),
                'paid_at' => $data['paid_at'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
                'proof_path' => $proofPath,
                'status' => 'pending',
                'wallet_transaction_id' => $pendingTx->id,
            ]);
        });
    }

    public function approve(ManualPaymentReport $report, User $admin, ?string $notes = null): ManualPaymentReport
    {
        if (! $report->isPending()) {
            throw new WalletException('Este reporte ya fue revisado.');
        }

        return DB::transaction(function () use ($report, $admin, $notes) {
            $report = ManualPaymentReport::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if (! $report->isPending()) {
                throw new WalletException('Este reporte ya fue revisado.');
            }

            $tx = $report->walletTransaction;
            if ($tx && $tx->status === 'pending') {
                $this->wallets->completePendingDeposit($tx);
            } else {
                $tx = $this->wallets->deposit(
                    user: $report->user,
                    amount: (float) $report->amount,
                    gateway: $report->method,
                    referenceId: $report->method.'_'.$report->reference_number,
                    meta: ['manual_report_id' => $report->id, 'approved_by' => $admin->id],
                    related: $report,
                    currency: $report->currency,
                    description: 'Depósito aprobado ('.$report->method.') ref '.$report->reference_number
                );
            }

            $report->update([
                'status' => 'approved',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
                'wallet_transaction_id' => $tx->id,
            ]);

            return $report->fresh(['user', 'walletTransaction', 'reviewer']);
        });
    }

    public function reject(ManualPaymentReport $report, User $admin, ?string $notes = null): ManualPaymentReport
    {
        if (! $report->isPending()) {
            throw new WalletException('Este reporte ya fue revisado.');
        }

        return DB::transaction(function () use ($report, $admin, $notes) {
            $report = ManualPaymentReport::whereKey($report->id)->lockForUpdate()->firstOrFail();

            if (! $report->isPending()) {
                throw new WalletException('Este reporte ya fue revisado.');
            }

            if ($report->walletTransaction && $report->walletTransaction->status === 'pending') {
                $this->wallets->failPendingDeposit(
                    $report->walletTransaction,
                    $notes ?? 'Rechazado por administración'
                );
            }

            $report->update([
                'status' => 'rejected',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            return $report->fresh(['user', 'walletTransaction', 'reviewer']);
        });
    }
}
