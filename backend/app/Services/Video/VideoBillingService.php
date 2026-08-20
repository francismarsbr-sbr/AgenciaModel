<?php

namespace App\Services\Video;

use App\Events\Video\VideoReactionSent;
use App\Events\Video\VideoSessionForceEnded;
use App\Events\Video\VideoSessionUpdated;
use App\Events\Video\VideoTipSent;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\VideoSessionException;
use App\Models\User;
use App\Models\VideoSession;
use App\Models\VideoSessionTransaction;
use App\Services\Wallet\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VideoBillingService
{
    public function __construct(protected WalletService $wallets) {}

    public function schedule(User $client, User $model, ?float $rate = null, ?int $prepaidMinutes = null): VideoSession
    {
        $this->assertClientModel($client, $model);

        return VideoSession::create([
            'client_id' => $client->id,
            'model_id' => $model->id,
            'rate_per_minute' => $rate ?? config('video.default_rate_per_minute'),
            'status' => VideoSession::STATUS_SCHEDULED,
            'scheduled_at' => now(),
            'prepaid_minutes' => $prepaidMinutes ?? config('video.prepaid_minutes'),
            'room_code' => Str::lower(Str::random(12)),
        ]);
    }

    /**
     * Inicia la llamada: bloquea depósito inicial (minutos prepago) en escrow.
     */
    public function start(VideoSession $session, User $actor): VideoSession
    {
        return DB::transaction(function () use ($session, $actor) {
            $session = VideoSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $session->isParticipant($actor)) {
                throw new VideoSessionException('No eres participante de esta sesión.');
            }

            if ($session->status === VideoSession::STATUS_ACTIVE) {
                return $session->fresh(['client', 'modelUser']);
            }

            if ($session->status !== VideoSession::STATUS_SCHEDULED) {
                throw new VideoSessionException('La sesión no puede iniciarse.');
            }

            $holdAmount = round((float) $session->rate_per_minute * (int) $session->prepaid_minutes, 2);
            $holdRef = 'VID-HOLD-'.$session->id.'-'.Str::upper(Str::random(8));

            try {
                $tx = $this->wallets->escrowHold(
                    user: $session->client,
                    amount: $holdAmount,
                    related: $session,
                    referenceId: $holdRef,
                    meta: ['video_session_id' => $session->id, 'type' => 'deposit_hold']
                );
            } catch (InsufficientFundsException $e) {
                throw new VideoSessionException(
                    "Saldo insuficiente para iniciar. Se requieren {$holdAmount} USD ({$session->prepaid_minutes} min prepago)."
                );
            }

            $this->recordTx($session, $session->client_id, null, 'deposit_hold', $holdAmount, $holdRef, $tx->id);

            $session->update([
                'status' => VideoSession::STATUS_ACTIVE,
                'started_at' => now(),
                'held_amount' => $holdAmount,
                'hold_reference' => $holdRef,
                'last_billed_at' => now(),
            ]);

            $fresh = $session->fresh(['client', 'modelUser']);
            broadcast(new VideoSessionUpdated($fresh))->toOthers();

            return $fresh;
        });
    }

    /**
     * Cobro de 1 minuto desde el hold. Si no alcanza, intenta recargar hold; si no, cierra.
     */
    public function billMinute(VideoSession $session): VideoSession
    {
        return DB::transaction(function () use ($session) {
            $session = VideoSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (! $session->isActive()) {
                return $session;
            }

            $rate = (float) $session->rate_per_minute;

            if ((float) $session->held_amount + 0.001 < $rate) {
                if (! $this->tryTopUpHold($session, $rate * (int) $session->prepaid_minutes)) {
                    return $this->forceEnd($session, 'insufficient_funds');
                }
                $session->refresh();
            }

            if ((float) $session->held_amount + 0.001 < $rate) {
                return $this->forceEnd($session, 'insufficient_funds');
            }

            $commission = (float) config('video.commission_percent', 10);
            $releaseRef = 'VID-MIN-'.$session->id.'-'.($session->billed_minutes + 1).'-'.Str::upper(Str::random(4));

            $result = $this->wallets->escrowReleaseWithCommission(
                fromUser: $session->client,
                toModel: $session->modelUser,
                grossAmount: $rate,
                commissionPercent: $commission,
                agencyUser: $commission > 0 ? $this->agencyUser() : null,
                related: $session,
                referenceId: $releaseRef,
                meta: [
                    'video_session_id' => $session->id,
                    'type' => 'minute_charge',
                    'minute' => $session->billed_minutes + 1,
                ]
            );

            $this->recordTx(
                $session,
                $session->client_id,
                $session->model_id,
                'minute_charge',
                $rate,
                $releaseRef,
                $result['debit']->id,
                ['model_amount' => $result['model_amount'], 'agency_fee' => $result['agency_fee']]
            );

            $session->update([
                'held_amount' => (float) $session->held_amount - $rate,
                'billed_amount' => (float) $session->billed_amount + $rate,
                'billed_minutes' => $session->billed_minutes + 1,
                'last_billed_at' => now(),
            ]);

            $fresh = $session->fresh(['client', 'modelUser']);
            broadcast(new VideoSessionUpdated($fresh));

            return $fresh;
        });
    }

    public function tip(VideoSession $session, User $client, float $amount, ?string $message = null): VideoSessionTransaction
    {
        if ((int) $client->id !== (int) $session->client_id) {
            throw new VideoSessionException('Solo el cliente puede enviar propinas.');
        }

        if (! $session->isActive()) {
            throw new VideoSessionException('La sesión no está activa.');
        }

        $min = (float) config('video.min_tip', 1);
        if ($amount < $min) {
            throw new VideoSessionException("La propina mínima es {$min} USD.");
        }

        return DB::transaction(function () use ($session, $client, $amount, $message) {
            $session = VideoSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            $commission = (float) config('video.commission_percent', 10);
            $ref = 'VID-TIP-'.$session->id.'-'.Str::upper(Str::random(8));

            // Propina: hold temporal 0 — cobro directo vía hold+release del monto exacto
            $this->wallets->escrowHold($client, $amount, $session, $ref.'-H', [
                'video_session_id' => $session->id,
                'type' => 'tip_hold',
            ]);

            $result = $this->wallets->escrowReleaseWithCommission(
                fromUser: $client,
                toModel: $session->modelUser,
                grossAmount: $amount,
                commissionPercent: $commission,
                agencyUser: $commission > 0 ? $this->agencyUser() : null,
                related: $session,
                referenceId: $ref,
                meta: ['video_session_id' => $session->id, 'type' => 'tip']
            );

            $vtx = $this->recordTx(
                $session,
                $client->id,
                $session->model_id,
                'tip',
                $amount,
                $ref,
                $result['debit']->id,
                ['message' => $message, 'model_amount' => $result['model_amount']]
            );

            $session->update([
                'tips_amount' => (float) $session->tips_amount + $amount,
            ]);

            broadcast(new VideoTipSent($session->fresh(['client', 'modelUser']), $vtx, $client));

            return $vtx;
        });
    }

    public function react(VideoSession $session, User $actor, string $emoji): void
    {
        if (! $session->isParticipant($actor)) {
            throw new VideoSessionException('No eres participante.');
        }

        if (! $session->isActive()) {
            throw new VideoSessionException('La sesión no está activa.');
        }

        $allowed = ['❤️', '🔥', '😍', '👏', '🌹', '💎', '⭐', '😘', '🎉', '💯'];
        if (! in_array($emoji, $allowed, true)) {
            throw new VideoSessionException('Emoji no permitido.');
        }

        broadcast(new VideoReactionSent($session, $actor, $emoji))->toOthers();
    }

    public function end(VideoSession $session, User $actor, string $reason = 'ended_by_user'): VideoSession
    {
        if (! $session->isParticipant($actor) && ! $actor->isAdmin()) {
            throw new VideoSessionException('No autorizado.');
        }

        return DB::transaction(function () use ($session, $reason) {
            $session = VideoSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if (in_array($session->status, [VideoSession::STATUS_ENDED, VideoSession::STATUS_CANCELLED], true)) {
                return $session;
            }

            return $this->closeSession($session, $reason, false);
        });
    }

    public function cancel(VideoSession $session, User $actor): VideoSession
    {
        if (! $session->isParticipant($actor)) {
            throw new VideoSessionException('No autorizado.');
        }

        return DB::transaction(function () use ($session) {
            $session = VideoSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($session->status !== VideoSession::STATUS_SCHEDULED) {
                throw new VideoSessionException('Solo se pueden cancelar sesiones programadas.');
            }

            $session->update([
                'status' => VideoSession::STATUS_CANCELLED,
                'ended_at' => now(),
                'end_reason' => 'cancelled',
            ]);

            return $session->fresh(['client', 'modelUser']);
        });
    }

    /**
     * Procesa cobros de todas las sesiones activas (job / scheduler).
     */
    public function billDueSessions(): int
    {
        $interval = (int) config('video.billing_interval_seconds', 60);
        $count = 0;

        VideoSession::query()
            ->where('status', VideoSession::STATUS_ACTIVE)
            ->where(function ($q) use ($interval) {
                $q->whereNull('last_billed_at')
                    ->orWhere('last_billed_at', '<=', now()->subSeconds($interval));
            })
            ->orderBy('id')
            ->chunkById(20, function ($sessions) use (&$count) {
                foreach ($sessions as $session) {
                    $this->billMinute($session);
                    $count++;
                }
            });

        return $count;
    }

    protected function forceEnd(VideoSession $session, string $reason): VideoSession
    {
        $closed = $this->closeSession($session, $reason, true);
        broadcast(new VideoSessionForceEnded($closed, $reason));

        return $closed;
    }

    protected function closeSession(VideoSession $session, string $reason, bool $forced): VideoSession
    {
        $remaining = (float) $session->held_amount;

        if ($remaining > 0.009 && $session->hold_reference) {
            $tx = $this->wallets->releaseHold(
                user: $session->client,
                amount: $remaining,
                related: $session,
                meta: ['video_session_id' => $session->id, 'type' => 'hold_release', 'reason' => $reason]
            );

            $this->recordTx(
                $session,
                $session->client_id,
                null,
                'hold_release',
                $remaining,
                'VID-REL-'.$session->id.'-'.Str::upper(Str::random(6)),
                $tx->id
            );
        }

        $session->update([
            'status' => VideoSession::STATUS_ENDED,
            'ended_at' => now(),
            'held_amount' => 0,
            'end_reason' => $reason,
        ]);

        $fresh = $session->fresh(['client', 'modelUser']);

        if (! $forced) {
            broadcast(new VideoSessionUpdated($fresh));
        }

        return $fresh;
    }

    protected function tryTopUpHold(VideoSession $session, float $amount): bool
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return false;
        }

        try {
            $ref = 'VID-TOPUP-'.$session->id.'-'.Str::upper(Str::random(6));
            $tx = $this->wallets->escrowHold(
                user: $session->client,
                amount: $amount,
                related: $session,
                referenceId: $ref,
                meta: ['video_session_id' => $session->id, 'type' => 'deposit_hold_topup']
            );

            $this->recordTx($session, $session->client_id, null, 'deposit_hold', $amount, $ref, $tx->id);
            $session->update([
                'held_amount' => (float) $session->held_amount + $amount,
            ]);

            return true;
        } catch (InsufficientFundsException) {
            return false;
        }
    }

    protected function recordTx(
        VideoSession $session,
        int $fromUserId,
        ?int $toUserId,
        string $type,
        float $amount,
        ?string $referenceId,
        ?int $walletTxId = null,
        array $meta = []
    ): VideoSessionTransaction {
        return VideoSessionTransaction::create([
            'video_session_id' => $session->id,
            'from_user_id' => $fromUserId,
            'to_user_id' => $toUserId,
            'type' => $type,
            'amount' => $amount,
            'currency' => 'USD',
            'reference_id' => $referenceId,
            'wallet_transaction_id' => $walletTxId,
            'meta' => $meta,
        ]);
    }

    protected function assertClientModel(User $client, User $model): void
    {
        if (! $client->isCliente()) {
            throw new VideoSessionException('Solo un cliente puede solicitar la videollamada.');
        }
        if (! $model->isModelo()) {
            throw new VideoSessionException('El destinatario debe ser una modelo.');
        }
        if ($client->id === $model->id) {
            throw new VideoSessionException('No puedes llamarte a ti mismo.');
        }
    }

    protected function agencyUser(): ?User
    {
        $id = config('payments.agency.wallet_user_id');
        if ($id) {
            return User::find($id);
        }

        return User::query()->whereHas('rol', fn ($q) => $q->where('slug', 'admin'))->orderBy('id')->first();
    }
}
