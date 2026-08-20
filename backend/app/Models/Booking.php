<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_DISPUTED = 'disputed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'client_id',
        'model_id',
        'reserva_id',
        'amount',
        'currency',
        'status',
        'verification_code',
        'verification_code_generated_at',
        'verified_at',
        'agency_commission_percent',
        'agency_fee_amount',
        'model_payout_amount',
        'funds_held',
        'funds_settled',
        'escrow_hold_reference',
        'escrow_release_reference',
        'dispute_reason',
        'dispute_opened_by',
        'dispute_resolution',
        'dispute_resolved_by',
        'dispute_resolved_at',
        'dispute_notes',
        'expires_at',
        'accepted_at',
        'completed_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'agency_commission_percent' => 'decimal:2',
            'agency_fee_amount' => 'decimal:2',
            'model_payout_amount' => 'decimal:2',
            'funds_held' => 'boolean',
            'funds_settled' => 'boolean',
            'verification_code_generated_at' => 'datetime',
            'verified_at' => 'datetime',
            'dispute_resolved_at' => 'datetime',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function modelUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'model_id');
    }

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'reserva_id');
    }

    public function disputeResolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispute_resolved_by');
    }

    public function isFunded(): bool
    {
        return $this->funds_held && ! $this->funds_settled;
    }

    public function canBeAccepted(): bool
    {
        return $this->status === self::STATUS_REQUESTED && $this->isFunded();
    }

    public function canBeVerified(): bool
    {
        return in_array($this->status, [self::STATUS_ACCEPTED, self::STATUS_IN_PROGRESS], true)
            && $this->isFunded()
            && filled($this->verification_code);
    }
}
