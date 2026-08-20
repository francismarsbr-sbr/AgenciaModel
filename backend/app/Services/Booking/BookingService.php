<?php

namespace App\Services\Booking;

use App\Exceptions\BookingException;
use App\Exceptions\InsufficientFundsException;
use App\Models\Booking;
use App\Models\Reserva;
use App\Models\User;
use App\Services\Wallet\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(protected WalletService $wallets) {}

    /**
     * Cliente contrata: retiene fondos (escrow). El dinero NO va a la modelo todavía.
     */
    public function request(
        User $client,
        User $model,
        float $amount,
        ?Reserva $reserva = null,
        string $currency = 'USD'
    ): Booking {
        if (! $client->isCliente()) {
            throw new BookingException('Solo un cliente puede crear un booking.');
        }

        if (! $model->isModelo()) {
            throw new BookingException('El destinatario debe ser una modelo.');
        }

        if ($client->id === $model->id) {
            throw new BookingException('No puedes contratarte a ti mismo.');
        }

        if ($amount <= 0) {
            throw new BookingException('El monto debe ser mayor a cero.');
        }

        $currency = strtoupper($currency);
        if ($currency !== 'USD') {
            throw new BookingException('El escrow actualmente opera en USD. Recarga saldo USD en tu wallet.');
        }

        $commission = (float) config('payments.agency.commission_percent', 10);
        $ttl = (int) config('payments.bookings.request_ttl_minutes', 60);

        return DB::transaction(function () use ($client, $model, $amount, $reserva, $currency, $commission, $ttl) {
            if ($reserva) {
                $reserva = Reserva::whereKey($reserva->id)->lockForUpdate()->firstOrFail();

                if ((int) $reserva->cliente_id !== (int) $client->id) {
                    throw new BookingException('La reserva no pertenece a este cliente.');
                }

                if ((int) $reserva->modelo_id !== (int) $model->id) {
                    throw new BookingException('La modelo no coincide con la reserva.');
                }

                if ($reserva->estatus !== 'confirmada') {
                    throw new BookingException('Solo se puede fondear una reserva confirmada por la modelo.');
                }

                if (in_array($reserva->estatus_pago, ['en_escrow', 'pagado'], true)) {
                    throw new BookingException('Esta reserva ya tiene fondos retenidos o pagados.');
                }

                if (Booking::where('reserva_id', $reserva->id)->exists()) {
                    throw new BookingException('Ya existe un booking para esta reserva.');
                }

                $amount = (float) $reserva->precio_total;
            }

            $holdRef = 'BK-HOLD-'.Str::upper(Str::random(12));

            $booking = Booking::create([
                'client_id' => $client->id,
                'model_id' => $model->id,
                'reserva_id' => $reserva?->id,
                'amount' => $amount,
                'currency' => strtoupper($currency),
                'status' => Booking::STATUS_REQUESTED,
                'agency_commission_percent' => $commission,
                'funds_held' => false,
                'funds_settled' => false,
                'escrow_hold_reference' => $holdRef,
                'expires_at' => now()->addMinutes($ttl),
            ]);

            try {
                $this->wallets->escrowHold(
                    user: $client,
                    amount: $amount,
                    related: $booking,
                    referenceId: $holdRef,
                    meta: [
                        'booking_id' => $booking->id,
                        'model_id' => $model->id,
                        'reserva_id' => $reserva?->id,
                    ]
                );
            } catch (InsufficientFundsException $e) {
                $booking->delete();
                throw $e;
            }

            $booking->update(['funds_held' => true]);

            if ($reserva) {
                $reserva->update([
                    'estatus_pago' => 'en_escrow',
                    'metodo_pago' => strtoupper($currency) === 'USDT' ? 'USDT' : 'USD',
                ]);
            }

            return $booking->fresh(['client', 'modelUser', 'reserva.servicio']);
        });
    }

    /**
     * Modelo acepta: genera OTP de verificación de asistencia.
     */
    public function accept(Booking $booking, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $actor) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ((int) $actor->id !== (int) $booking->model_id) {
                throw new BookingException('Solo la modelo asignada puede aceptar el booking.');
            }

            if (! $booking->canBeAccepted()) {
                throw new BookingException('Este booking no puede aceptarse en su estado actual.');
            }

            if ($booking->expires_at && $booking->expires_at->isPast()) {
                return $this->cancelInternal($booking, 'Expiró el tiempo de aceptación', 'system');
            }

            $code = $this->generateVerificationCode();

            $booking->update([
                'status' => Booking::STATUS_ACCEPTED,
                'verification_code' => $code,
                'verification_code_generated_at' => now(),
                'accepted_at' => now(),
            ]);

            return $booking->fresh(['client', 'modelUser', 'reserva.servicio']);
        });
    }

    /**
     * Modelo rechaza o cliente cancela mientras está requested → fondos vuelven al cliente.
     */
    public function cancel(Booking $booking, User $actor, ?string $reason = null): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $reason) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $isClient = (int) $actor->id === (int) $booking->client_id;
            $isModel = (int) $actor->id === (int) $booking->model_id;

            if (! $isClient && ! $isModel) {
                throw new BookingException('No autorizado para cancelar este booking.');
            }

            if (! in_array($booking->status, [Booking::STATUS_REQUESTED, Booking::STATUS_ACCEPTED], true)) {
                throw new BookingException('Solo se pueden cancelar bookings requested o accepted.');
            }

            // Tras aceptar, solo el cliente puede cancelar (antes de verificar), liberando escrow.
            if ($booking->status === Booking::STATUS_ACCEPTED && $isModel) {
                throw new BookingException('Tras aceptar, la modelo no puede cancelar: reporta disputa si hay inasistencia.');
            }

            return $this->cancelInternal(
                $booking,
                $reason ?? ($isModel ? 'Rechazado por la modelo' : 'Cancelado por el cliente'),
                $isModel ? 'model' : 'client'
            );
        });
    }

    /**
     * Expira bookings requested vencidos y libera escrow.
     */
    public function expireOverdue(): int
    {
        $count = 0;
        Booking::query()
            ->where('status', Booking::STATUS_REQUESTED)
            ->where('funds_held', true)
            ->where('funds_settled', false)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->orderBy('id')
            ->chunkById(50, function ($chunk) use (&$count) {
                foreach ($chunk as $booking) {
                    DB::transaction(function () use ($booking, &$count) {
                        $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
                        if (! $locked || $locked->status !== Booking::STATUS_REQUESTED || $locked->funds_settled) {
                            return;
                        }
                        $this->cancelInternal($locked, 'Expiró sin aceptación de la modelo', 'system');
                        $count++;
                    });
                }
            });

        return $count;
    }

    /**
     * Modelo marca inicio de servicio (opcional).
     */
    public function markInProgress(Booking $booking, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $actor) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ((int) $actor->id !== (int) $booking->model_id) {
                throw new BookingException('Solo la modelo puede marcar el servicio en progreso.');
            }

            if ($booking->status !== Booking::STATUS_ACCEPTED) {
                throw new BookingException('Solo un booking accepted puede pasar a in_progress.');
            }

            $booking->update(['status' => Booking::STATUS_IN_PROGRESS]);

            return $booking->fresh(['client', 'modelUser', 'reserva.servicio']);
        });
    }

    /**
     * Modelo ingresa el OTP del cliente → completed + libera fondos (neto comisión).
     */
    public function verifyAttendance(Booking $booking, User $actor, string $code): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $code) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ((int) $actor->id !== (int) $booking->model_id) {
                throw new BookingException('Solo la modelo puede validar el código de asistencia.');
            }

            if (! $booking->canBeVerified()) {
                throw new BookingException('Este booking no está listo para verificación.');
            }

            if (! hash_equals((string) $booking->verification_code, trim($code))) {
                throw new BookingException('Código de verificación incorrecto.');
            }

            return $this->settleToModel($booking);
        });
    }

    /**
     * Cliente o modelo reporta disputa / inasistencia.
     */
    public function openDispute(Booking $booking, User $actor, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $reason) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $isClient = (int) $actor->id === (int) $booking->client_id;
            $isModel = (int) $actor->id === (int) $booking->model_id;

            if (! $isClient && ! $isModel) {
                throw new BookingException('No autorizado para abrir disputa.');
            }

            if (! in_array($booking->status, [
                Booking::STATUS_ACCEPTED,
                Booking::STATUS_IN_PROGRESS,
            ], true)) {
                throw new BookingException('Solo se puede disputar un booking accepted o in_progress.');
            }

            if (! $booking->isFunded()) {
                throw new BookingException('No hay fondos en escrow para disputar.');
            }

            $booking->update([
                'status' => Booking::STATUS_DISPUTED,
                'dispute_reason' => $reason,
                'dispute_opened_by' => $isClient ? 'client' : 'model',
            ]);

            return $booking->fresh(['client', 'modelUser', 'reserva.servicio']);
        });
    }

    /**
     * Admin resuelve disputa. Única intervención administrativa en dinero cliente↔modelo.
     */
    public function resolveDispute(
        Booking $booking,
        User $admin,
        string $resolution,
        ?string $notes = null
    ): Booking {
        if (! $admin->isAdmin()) {
            throw new BookingException('Solo un administrador puede resolver disputas.');
        }

        if (! in_array($resolution, ['refund_client', 'release_model'], true)) {
            throw new BookingException('Resolución inválida.');
        }

        return DB::transaction(function () use ($booking, $admin, $resolution, $notes) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== Booking::STATUS_DISPUTED) {
                throw new BookingException('El booking no está en disputa.');
            }

            if (! $booking->isFunded()) {
                throw new BookingException('Los fondos ya fueron liquidados.');
            }

            if ($resolution === 'refund_client') {
                $this->wallets->releaseHold(
                    user: $booking->client,
                    amount: (float) $booking->amount,
                    related: $booking,
                    meta: [
                        'booking_id' => $booking->id,
                        'dispute_resolution' => 'refund_client',
                        'resolved_by' => $admin->id,
                    ]
                );

                $booking->update([
                    'status' => Booking::STATUS_CANCELLED,
                    'funds_held' => false,
                    'funds_settled' => true,
                    'cancelled_at' => now(),
                    'cancel_reason' => 'Disputa resuelta a favor del cliente',
                    'dispute_resolution' => 'refund_client',
                    'dispute_resolved_by' => $admin->id,
                    'dispute_resolved_at' => now(),
                    'dispute_notes' => $notes,
                ]);

                if ($booking->reserva_id) {
                    Reserva::whereKey($booking->reserva_id)->update([
                        'estatus_pago' => 'reembolsado',
                        'estatus' => 'cancelada',
                    ]);
                }
            } else {
                $this->settleToModel($booking, [
                    'dispute_resolution' => 'release_model',
                    'resolved_by' => $admin->id,
                ]);

                $booking->refresh();
                $booking->update([
                    'dispute_resolution' => 'release_model',
                    'dispute_resolved_by' => $admin->id,
                    'dispute_resolved_at' => now(),
                    'dispute_notes' => $notes,
                ]);
            }

            return $booking->fresh(['client', 'modelUser', 'reserva.servicio', 'disputeResolver']);
        });
    }

    protected function settleToModel(Booking $booking, array $extraMeta = []): Booking
    {
        if ($booking->funds_settled || ! $booking->funds_held) {
            throw new BookingException('Los fondos ya fueron liquidados o no hay retención.');
        }

        $agencyUser = $this->resolveAgencyUser();
        $commission = (float) $booking->agency_commission_percent;
        $releaseRef = 'BK-REL-'.$booking->id.'-'.Str::upper(Str::random(8));

        $result = $this->wallets->escrowReleaseWithCommission(
            fromUser: $booking->client,
            toModel: $booking->modelUser,
            grossAmount: (float) $booking->amount,
            commissionPercent: $commission,
            agencyUser: $commission > 0 ? $agencyUser : null,
            related: $booking,
            referenceId: $releaseRef,
            meta: array_merge(['booking_id' => $booking->id], $extraMeta)
        );

        $booking->update([
            'status' => Booking::STATUS_COMPLETED,
            'funds_held' => false,
            'funds_settled' => true,
            'escrow_release_reference' => $releaseRef,
            'agency_fee_amount' => $result['agency_fee'],
            'model_payout_amount' => $result['model_amount'],
            'verified_at' => $booking->verified_at ?? now(),
            'completed_at' => now(),
        ]);

        if ($booking->reserva_id) {
            Reserva::whereKey($booking->reserva_id)->update([
                'estatus' => 'completada',
                'estatus_pago' => 'pagado',
                'pagado_en' => now(),
            ]);
        }

        return $booking->fresh(['client', 'modelUser', 'reserva.servicio']);
    }

    protected function cancelInternal(Booking $booking, string $reason, string $by): Booking
    {
        if ($booking->funds_settled) {
            throw new BookingException('No se puede cancelar un booking ya liquidado.');
        }

        if ($booking->funds_held) {
            $this->wallets->releaseHold(
                user: $booking->client,
                amount: (float) $booking->amount,
                related: $booking,
                meta: [
                    'booking_id' => $booking->id,
                    'cancelled_by' => $by,
                    'reason' => $reason,
                ]
            );
        }

        $booking->update([
            'status' => Booking::STATUS_CANCELLED,
            'funds_held' => false,
            'funds_settled' => true,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
            'verification_code' => null,
        ]);

        if ($booking->reserva_id) {
            $reservaUpdate = ['estatus_pago' => 'reembolsado'];
            if ($by !== 'client') {
                $reservaUpdate['estatus'] = 'cancelada';
            }
            Reserva::whereKey($booking->reserva_id)->update($reservaUpdate);
        }

        return $booking->fresh(['client', 'modelUser', 'reserva.servicio']);
    }

    protected function generateVerificationCode(): string
    {
        $length = (int) config('payments.bookings.verification_code_length', 6);
        $max = (10 ** $length) - 1;
        $min = 10 ** ($length - 1);

        return (string) random_int($min, $max);
    }

    protected function resolveAgencyUser(): User
    {
        $configuredId = config('payments.agency.wallet_user_id');

        if ($configuredId) {
            return User::findOrFail($configuredId);
        }

        $admin = User::query()
            ->whereHas('rol', fn ($q) => $q->where('slug', 'admin'))
            ->orderBy('id')
            ->first();

        if (! $admin) {
            throw new BookingException('No hay cuenta de agencia configurada para recibir comisiones.');
        }

        return $admin;
    }
}
