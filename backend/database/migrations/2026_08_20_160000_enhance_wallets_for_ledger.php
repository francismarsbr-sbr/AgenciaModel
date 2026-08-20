<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->decimal('balance', 12, 2)->default(0)->after('usuario_id');
            $table->string('currency', 10)->default('USD')->after('balance');
            $table->decimal('balance_usdt', 18, 8)->default(0)->after('binance_crypto');
            $table->decimal('balance_held', 12, 2)->default(0)->after('balance_usdt')
                ->comment('Fondos en escrow / retención');
        });

        // Sincroniza el ledger principal con el saldo fiat existente
        DB::table('wallets')->update([
            'balance' => DB::raw('COALESCE(balance_fiat, 0)'),
            'currency' => 'USD',
            'balance_usdt' => DB::raw('COALESCE(binance_crypto, 0)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn(['balance', 'currency', 'balance_usdt', 'balance_held']);
        });
    }
};
