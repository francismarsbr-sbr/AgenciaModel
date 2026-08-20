<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManualPaymentReport extends Model
{
    protected $fillable = [
        'user_id',
        'wallet_id',
        'method',
        'amount',
        'currency',
        'reference_number',
        'sender_name',
        'sender_phone',
        'sender_bank',
        'destination_phone',
        'destination_bank',
        'destination_id',
        'paid_at',
        'notes',
        'proof_path',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'wallet_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
