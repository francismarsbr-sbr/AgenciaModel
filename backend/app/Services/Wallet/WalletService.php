<?php

namespace App\Services\Wallet;

use App\Exceptions\InsufficientFundsException;
use App\Exceptions\WalletException;
use App\Models\Reserva;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletService
{
    public function getOrCreateWallet(User $user): Wallet
    {
        return Wallet::firstOrCreate(
            ['usuario_id' => $user->id],
            [
                'balance' => 0,
                'currency' => config('payments.default_currency', 'USD'),
                'balance_fiat' => 0,
                'binance_crypto' => 0,
                'balance_usdt' => 0,
                'balance_held' => 0,
            ]
        );
    }

    /**
     * Depósito acreditado (Stripe/PayPal webhook, Zelle/Pago Móvil aprobado, etc.)
     */
    public function deposit(
        User $user,
        float $amount,
        string $gateway,
        ?string $referenceId = null,
        array $meta = [],
        ?Model $related = null,
        string $currency = 'USD',
        ?string $description = null
    ): WalletTransaction {
        $this->assertPositiveAmount($amount);

        return DB::transaction(function () use ($user, $amount, $gateway, $referenceId, $meta, $related, $currency, $description) {
            if ($referenceId && $this->transactionExists($gateway, $referenceId)) {
                $existing = WalletTransaction::where('gateway', $gateway)
                    ->where('reference_id', $referenceId)
                    ->firstOrFail();

                if ($existing->type === 'deposit' && $existing->status === 'pending') {
                    return $this->completePendingDeposit($existing);
                }

                return $existing;
            }

            $wallet = $this->lockWallet($user);

            $before = (float) $wallet->balance;
            $after = $before + $amount;

            $wallet->balance = $after;
            $wallet->balance_fiat = $after;
            $wallet->save();

            return $this->createTransaction(
                wallet: $wallet,
                user: $user,
                type: 'deposit',
                amount: $amount,
                currency: $currency,
                gateway: $gateway,
                referenceId: $referenceId,
                status: 'completed',
                related: $related,
                meta: $meta,
                description: $description ?? "Depósito vía {$gateway}",
                balanceBefore: $before,
                balanceAfter: $after
            );
        });
    }

    /**
     * Pago de reserva: debita cliente y acredita modelo (transferencia interna).
     * Soporta USD (balance) y USDT (balance_usdt), manteniendo columnas legacy sincronizadas.
     */
    public function payReservation(User $cliente, Reserva $reserva, string $currency = 'USD'): array
    {
        $amount = (float) $reserva->precio_total;
        $this->assertPositiveAmount($amount);
        $currency = strtoupper($currency);

        if (! in_array($currency, ['USD', 'USDT'], true)) {
            throw new WalletException('Moneda no soportada para pago de reserva.');
        }

        if ($reserva->estatus !== 'confirmada') {
            throw new WalletException('Solo se pueden pagar reservas confirmadas.');
        }

        if ($reserva->estatus_pago === 'pagado') {
            throw new WalletException('Esta reserva ya fue pagada.');
        }

        return DB::transaction(function () use ($cliente, $reserva, $amount, $currency) {
            $walletCliente = $this->lockWallet($cliente);
            $walletModelo = $this->lockWallet($reserva->modelo);

            $available = $this->availableInCurrency($walletCliente, $currency);
            if ($available < $amount) {
                throw new InsufficientFundsException(
                    "Saldo insuficiente. Disponible: {$available} {$currency}, requerido: {$amount}."
                );
            }

            $ref = 'RES-'.$reserva->id.'-'.Str::upper(Str::random(8));

            $beforeCliente = $this->balanceInCurrency($walletCliente, $currency);
            $this->debitCurrency($walletCliente, $currency, $amount);
            $afterCliente = $this->balanceInCurrency($walletCliente, $currency);

            $txOut = $this->createTransaction(
                wallet: $walletCliente,
                user: $cliente,
                type: 'payment',
                amount: $amount,
                currency: $currency,
                gateway: 'internal',
                referenceId: $ref.'-OUT',
                status: 'completed',
                related: $reserva,
                meta: ['direction' => 'debit', 'counterpart_user_id' => $reserva->modelo_id],
                description: "Pago reserva #{$reserva->id}",
                balanceBefore: $beforeCliente,
                balanceAfter: $afterCliente
            );

            $beforeModelo = $this->balanceInCurrency($walletModelo, $currency);
            $this->creditCurrency($walletModelo, $currency, $amount);
            $afterModelo = $this->balanceInCurrency($walletModelo, $currency);

            $txIn = $this->createTransaction(
                wallet: $walletModelo,
                user: $reserva->modelo,
                type: 'transfer_in',
                amount: $amount,
                currency: $currency,
                gateway: 'internal',
                referenceId: $ref.'-IN',
                status: 'completed',
                related: $reserva,
                meta: ['direction' => 'credit', 'counterpart_user_id' => $cliente->id],
                description: "Cobro reserva #{$reserva->id}",
                balanceBefore: $beforeModelo,
                balanceAfter: $afterModelo
            );

            $reserva->update([
                'estatus_pago' => 'pagado',
                'metodo_pago' => $currency,
                'pagado_en' => now(),
            ]);

            return [
                'debit' => $txOut,
                'credit' => $txIn,
                'wallet' => $walletCliente->fresh(),
                'reserva' => $reserva->fresh(['modelo', 'cliente', 'servicio']),
            ];
        });
    }

    /**
     * Retiene fondos (escrow) sin salir de la wallet del usuario.
     */
    public function escrowHold(
        User $user,
        float $amount,
        ?Model $related = null,
        ?string $referenceId = null,
        array $meta = []
    ): WalletTransaction {
        $this->assertPositiveAmount($amount);

        return DB::transaction(function () use ($user, $amount, $related, $referenceId, $meta) {
            $wallet = $this->lockWallet($user);
            $available = (float) $wallet->balance - (float) $wallet->balance_held;

            if ($available < $amount) {
                throw new InsufficientFundsException('Saldo disponible insuficiente para retención escrow.');
            }

            $before = (float) $wallet->balance;
            $wallet->balance_held = (float) $wallet->balance_held + $amount;
            $wallet->save();

            return $this->createTransaction(
                wallet: $wallet,
                user: $user,
                type: 'escrow_hold',
                amount: $amount,
                currency: $wallet->currency,
                gateway: 'internal',
                referenceId: $referenceId ?? 'ESC-HOLD-'.Str::upper(Str::random(10)),
                status: 'completed',
                related: $related,
                meta: $meta,
                description: 'Retención escrow',
                balanceBefore: $before,
                balanceAfter: $before
            );
        });
    }

    /**
     * Libera escrow hacia un beneficiario distinto: baja held + balance del origen y acredita al destino.
     * Para cancelar retención sin transferir, usa releaseHold().
     */
    public function escrowRelease(
        User $fromUser,
        User $toUser,
        float $amount,
        ?Model $related = null,
        ?string $referenceId = null,
        array $meta = []
    ): array {
        $this->assertPositiveAmount($amount);

        if ($fromUser->id === $toUser->id) {
            throw new WalletException('Para liberar retención al mismo usuario use releaseHold().');
        }

        return DB::transaction(function () use ($fromUser, $toUser, $amount, $related, $referenceId, $meta) {
            // Orden estable de locks para evitar deadlocks
            $ids = [$fromUser->id, $toUser->id];
            sort($ids);
            $wallets = [];
            foreach ($ids as $uid) {
                $user = $uid === $fromUser->id ? $fromUser : $toUser;
                $wallets[$uid] = $this->lockWallet($user);
            }

            $walletFrom = $wallets[$fromUser->id];
            $walletTo = $wallets[$toUser->id];

            if ((float) $walletFrom->balance_held < $amount) {
                throw new WalletException('No hay fondos retenidos suficientes para liberar.');
            }

            $ref = $referenceId ?? 'ESC-REL-'.Str::upper(Str::random(10));
            $beforeFrom = (float) $walletFrom->balance;

            $walletFrom->balance_held = (float) $walletFrom->balance_held - $amount;
            $walletFrom->balance = $beforeFrom - $amount;
            $walletFrom->balance_fiat = $walletFrom->balance;
            $walletFrom->save();

            $txOut = $this->createTransaction(
                wallet: $walletFrom,
                user: $fromUser,
                type: 'escrow_release',
                amount: $amount,
                currency: $walletFrom->currency,
                gateway: 'internal',
                referenceId: $ref.'-OUT',
                status: 'completed',
                related: $related,
                meta: array_merge($meta, ['direction' => 'debit', 'counterpart_user_id' => $toUser->id]),
                description: 'Liberación escrow (débito)',
                balanceBefore: $beforeFrom,
                balanceAfter: (float) $walletFrom->balance
            );

            $beforeTo = (float) $walletTo->balance;
            $walletTo->balance = $beforeTo + $amount;
            $walletTo->balance_fiat = $walletTo->balance;
            $walletTo->save();

            $txIn = $this->createTransaction(
                wallet: $walletTo,
                user: $toUser,
                type: 'transfer_in',
                amount: $amount,
                currency: $walletTo->currency,
                gateway: 'internal',
                referenceId: $ref.'-IN',
                status: 'completed',
                related: $related,
                meta: array_merge($meta, ['direction' => 'credit', 'counterpart_user_id' => $fromUser->id]),
                description: 'Liberación escrow (crédito)',
                balanceBefore: $beforeTo,
                balanceAfter: (float) $walletTo->balance
            );

            return ['debit' => $txOut, 'credit' => $txIn];
        });
    }

    /**
     * Libera escrow hacia modelo + comisión agencia en una sola operación atómica.
     *
     * @return array{debit: WalletTransaction, model_credit: WalletTransaction, agency_credit: ?WalletTransaction, model_amount: float, agency_fee: float}
     */
    public function escrowReleaseWithCommission(
        User $fromUser,
        User $toModel,
        float $grossAmount,
        float $commissionPercent,
        ?User $agencyUser = null,
        ?Model $related = null,
        ?string $referenceId = null,
        array $meta = []
    ): array {
        $this->assertPositiveAmount($grossAmount);

        if ($commissionPercent < 0 || $commissionPercent > 100) {
            throw new WalletException('La comisión debe estar entre 0 y 100.');
        }

        $agencyFee = round($grossAmount * ($commissionPercent / 100), 2);
        $modelAmount = round($grossAmount - $agencyFee, 2);

        if ($modelAmount <= 0) {
            throw new WalletException('El payout de la modelo debe ser mayor a cero.');
        }

        if ($agencyFee > 0 && ! $agencyUser) {
            throw new WalletException('Se requiere cuenta de agencia para acreditar la comisión.');
        }

        if ($agencyFee > 0 && $agencyUser && $agencyUser->id === $fromUser->id) {
            throw new WalletException('La cuenta de agencia no puede ser la del cliente.');
        }

        return DB::transaction(function () use (
            $fromUser,
            $toModel,
            $grossAmount,
            $agencyFee,
            $modelAmount,
            $agencyUser,
            $related,
            $referenceId,
            $meta
        ) {
            $userIds = array_unique(array_filter([
                $fromUser->id,
                $toModel->id,
                $agencyUser?->id,
            ]));
            sort($userIds);

            $wallets = [];
            foreach ($userIds as $uid) {
                $u = match ($uid) {
                    $fromUser->id => $fromUser,
                    $toModel->id => $toModel,
                    default => $agencyUser,
                };
                $wallets[$uid] = $this->lockWallet($u);
            }

            $walletFrom = $wallets[$fromUser->id];
            if ((float) $walletFrom->balance_held < $grossAmount) {
                throw new WalletException('No hay fondos retenidos suficientes para liberar.');
            }

            $ref = $referenceId ?? 'ESC-REL-'.Str::upper(Str::random(10));
            $beforeFrom = (float) $walletFrom->balance;

            $walletFrom->balance_held = (float) $walletFrom->balance_held - $grossAmount;
            $walletFrom->balance = $beforeFrom - $grossAmount;
            $walletFrom->balance_fiat = $walletFrom->balance;
            $walletFrom->save();

            $txOut = $this->createTransaction(
                wallet: $walletFrom,
                user: $fromUser,
                type: 'escrow_release',
                amount: $grossAmount,
                currency: $walletFrom->currency,
                gateway: 'internal',
                referenceId: $ref.'-OUT',
                status: 'completed',
                related: $related,
                meta: array_merge($meta, [
                    'direction' => 'debit',
                    'model_amount' => $modelAmount,
                    'agency_fee' => $agencyFee,
                ]),
                description: 'Liberación escrow (débito bruto)',
                balanceBefore: $beforeFrom,
                balanceAfter: (float) $walletFrom->balance
            );

            $walletModel = $wallets[$toModel->id];
            $beforeModel = (float) $walletModel->balance;
            $walletModel->balance = $beforeModel + $modelAmount;
            $walletModel->balance_fiat = $walletModel->balance;
            $walletModel->save();

            $txModel = $this->createTransaction(
                wallet: $walletModel,
                user: $toModel,
                type: 'transfer_in',
                amount: $modelAmount,
                currency: $walletModel->currency,
                gateway: 'internal',
                referenceId: $ref.'-MODEL',
                status: 'completed',
                related: $related,
                meta: array_merge($meta, ['direction' => 'credit', 'role' => 'model']),
                description: 'Pago por servicio (neto de comisión)',
                balanceBefore: $beforeModel,
                balanceAfter: (float) $walletModel->balance
            );

            $txAgency = null;
            if ($agencyFee > 0 && $agencyUser) {
                $walletAgency = $wallets[$agencyUser->id];
                $beforeAgency = (float) $walletAgency->balance;
                $walletAgency->balance = $beforeAgency + $agencyFee;
                $walletAgency->balance_fiat = $walletAgency->balance;
                $walletAgency->save();

                $txAgency = $this->createTransaction(
                    wallet: $walletAgency,
                    user: $agencyUser,
                    type: 'transfer_in',
                    amount: $agencyFee,
                    currency: $walletAgency->currency,
                    gateway: 'internal',
                    referenceId: $ref.'-FEE',
                    status: 'completed',
                    related: $related,
                    meta: array_merge($meta, ['direction' => 'credit', 'role' => 'agency_fee']),
                    description: 'Comisión de agencia',
                    balanceBefore: $beforeAgency,
                    balanceAfter: (float) $walletAgency->balance
                );
            }

            return [
                'debit' => $txOut,
                'model_credit' => $txModel,
                'agency_credit' => $txAgency,
                'model_amount' => $modelAmount,
                'agency_fee' => $agencyFee,
            ];
        });
    }

    /**
     * Libera retención sin mover fondos fuera del usuario (cancela hold).
     */
    public function releaseHold(User $user, float $amount, ?Model $related = null, array $meta = []): WalletTransaction
    {
        $this->assertPositiveAmount($amount);

        return DB::transaction(function () use ($user, $amount, $related, $meta) {
            $wallet = $this->lockWallet($user);

            if ((float) $wallet->balance_held < $amount) {
                throw new WalletException('No hay fondos retenidos suficientes.');
            }

            $before = (float) $wallet->balance;
            $wallet->balance_held = (float) $wallet->balance_held - $amount;
            $wallet->save();

            return $this->createTransaction(
                wallet: $wallet,
                user: $user,
                type: 'escrow_release',
                amount: $amount,
                currency: $wallet->currency,
                gateway: 'internal',
                referenceId: 'ESC-FREE-'.Str::upper(Str::random(10)),
                status: 'completed',
                related: $related,
                meta: $meta,
                description: 'Liberación de retención (fondos disponibles nuevamente)',
                balanceBefore: $before,
                balanceAfter: $before
            );
        });
    }

    public function refund(
        User $user,
        float $amount,
        string $gateway = 'internal',
        ?string $referenceId = null,
        ?Model $related = null,
        array $meta = [],
        ?string $description = null
    ): WalletTransaction {
        $this->assertPositiveAmount($amount);

        return DB::transaction(function () use ($user, $amount, $gateway, $referenceId, $related, $meta, $description) {
            if ($referenceId && $this->transactionExists($gateway, $referenceId)) {
                return WalletTransaction::where('gateway', $gateway)
                    ->where('reference_id', $referenceId)
                    ->firstOrFail();
            }

            $wallet = $this->lockWallet($user);
            $before = (float) $wallet->balance;
            $after = $before + $amount;

            $wallet->balance = $after;
            $wallet->balance_fiat = $after;
            $wallet->save();

            return $this->createTransaction(
                wallet: $wallet,
                user: $user,
                type: 'refund',
                amount: $amount,
                currency: $wallet->currency,
                gateway: $gateway,
                referenceId: $referenceId ?? 'REF-'.Str::upper(Str::random(10)),
                status: 'completed',
                related: $related,
                meta: $meta,
                description: $description ?? 'Reembolso',
                balanceBefore: $before,
                balanceAfter: $after
            );
        });
    }

    public function markPendingDeposit(
        User $user,
        float $amount,
        string $gateway,
        string $referenceId,
        array $meta = [],
        ?Model $related = null
    ): WalletTransaction {
        $this->assertPositiveAmount($amount);

        return DB::transaction(function () use ($user, $amount, $gateway, $referenceId, $meta, $related) {
            if ($this->transactionExists($gateway, $referenceId)) {
                return WalletTransaction::where('gateway', $gateway)
                    ->where('reference_id', $referenceId)
                    ->firstOrFail();
            }

            $wallet = $this->getOrCreateWallet($user);

            return $this->createTransaction(
                wallet: $wallet,
                user: $user,
                type: 'deposit',
                amount: $amount,
                currency: $wallet->currency,
                gateway: $gateway,
                referenceId: $referenceId,
                status: 'pending',
                related: $related,
                meta: $meta,
                description: "Depósito pendiente vía {$gateway}",
                balanceBefore: (float) $wallet->balance,
                balanceAfter: (float) $wallet->balance
            );
        });
    }

    public function completePendingDeposit(WalletTransaction $transaction): WalletTransaction
    {
        if ($transaction->type !== 'deposit') {
            throw new WalletException('La transacción no es un depósito.');
        }

        if ($transaction->status === 'completed') {
            return $transaction;
        }

        if ($transaction->status !== 'pending') {
            throw new WalletException('Solo se pueden completar depósitos pendientes.');
        }

        return DB::transaction(function () use ($transaction) {
            $wallet = Wallet::whereKey($transaction->wallet_id)->lockForUpdate()->firstOrFail();
            $before = (float) $wallet->balance;
            $after = $before + (float) $transaction->amount;

            $wallet->balance = $after;
            $wallet->balance_fiat = $after;
            $wallet->save();

            $transaction->update([
                'status' => 'completed',
                'balance_before' => $before,
                'balance_after' => $after,
            ]);

            return $transaction->fresh();
        });
    }

    public function failPendingDeposit(WalletTransaction $transaction, ?string $reason = null): WalletTransaction
    {
        if ($transaction->status !== 'pending') {
            throw new WalletException('Solo se pueden fallar depósitos pendientes.');
        }

        $meta = $transaction->meta ?? [];
        $meta['failure_reason'] = $reason;

        $transaction->update([
            'status' => 'failed',
            'meta' => $meta,
        ]);

        return $transaction->fresh();
    }

    protected function lockWallet(User $user): Wallet
    {
        $this->getOrCreateWallet($user);

        return Wallet::where('usuario_id', $user->id)->lockForUpdate()->firstOrFail();
    }

    protected function transactionExists(string $gateway, string $referenceId): bool
    {
        return WalletTransaction::where('gateway', $gateway)
            ->where('reference_id', $referenceId)
            ->exists();
    }

    protected function createTransaction(
        Wallet $wallet,
        User $user,
        string $type,
        float $amount,
        string $currency,
        string $gateway,
        ?string $referenceId,
        string $status,
        ?Model $related,
        array $meta,
        string $description,
        float $balanceBefore,
        float $balanceAfter
    ): WalletTransaction {
        return WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'currency' => $currency,
            'gateway' => $gateway,
            'reference_id' => $referenceId,
            'status' => $status,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
            'meta' => $meta,
            'description' => $description,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
        ]);
    }

    protected function assertPositiveAmount(float $amount): void
    {
        if ($amount <= 0) {
            throw new WalletException('El monto debe ser mayor a cero.');
        }
    }

    protected function balanceInCurrency(Wallet $wallet, string $currency): float
    {
        return $currency === 'USDT'
            ? (float) $wallet->balance_usdt
            : (float) $wallet->balance;
    }

    protected function availableInCurrency(Wallet $wallet, string $currency): float
    {
        if ($currency === 'USDT') {
            return (float) $wallet->balance_usdt;
        }

        return (float) $wallet->balance - (float) $wallet->balance_held;
    }

    protected function debitCurrency(Wallet $wallet, string $currency, float $amount): void
    {
        if ($currency === 'USDT') {
            $wallet->balance_usdt = (float) $wallet->balance_usdt - $amount;
            $wallet->binance_crypto = $wallet->balance_usdt;
        } else {
            $wallet->balance = (float) $wallet->balance - $amount;
            $wallet->balance_fiat = $wallet->balance;
        }
        $wallet->save();
    }

    protected function creditCurrency(Wallet $wallet, string $currency, float $amount): void
    {
        if ($currency === 'USDT') {
            $wallet->balance_usdt = (float) $wallet->balance_usdt + $amount;
            $wallet->binance_crypto = $wallet->balance_usdt;
        } else {
            $wallet->balance = (float) $wallet->balance + $amount;
            $wallet->balance_fiat = $wallet->balance;
        }
        $wallet->save();
    }
}
