<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = [
        'usuario_id',
        'balance',
        'currency',
        'balance_fiat',
        'binance_crypto',
        'balance_usdt',
        'balance_held',
        'wallet_address',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'balance_fiat' => 'decimal:2',
            'binance_crypto' => 'decimal:8',
            'balance_usdt' => 'decimal:8',
            'balance_held' => 'decimal:2',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function historiales(): HasMany
    {
        return $this->hasMany(Historial::class, 'wallet_id');
    }

    public function availableBalance(): float
    {
        return (float) $this->balance - (float) $this->balance_held;
    }
}
