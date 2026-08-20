<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VideoSession extends Model
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ENDED = 'ended';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'client_id',
        'model_id',
        'rate_per_minute',
        'status',
        'started_at',
        'ended_at',
        'scheduled_at',
        'prepaid_minutes',
        'held_amount',
        'billed_amount',
        'tips_amount',
        'billed_minutes',
        'hold_reference',
        'room_code',
        'end_reason',
        'last_billed_at',
    ];

    protected function casts(): array
    {
        return [
            'rate_per_minute' => 'decimal:2',
            'held_amount' => 'decimal:2',
            'billed_amount' => 'decimal:2',
            'tips_amount' => 'decimal:2',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'last_billed_at' => 'datetime',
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

    public function transactions(): HasMany
    {
        return $this->hasMany(VideoSessionTransaction::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isParticipant(User $user): bool
    {
        return in_array((int) $user->id, [(int) $this->client_id, (int) $this->model_id], true);
    }
}
