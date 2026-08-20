<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', [
                'deposit',
                'payment',
                'refund',
                'escrow_hold',
                'escrow_release',
                'withdrawal',
                'transfer_in',
                'transfer_out',
            ]);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('USD');
            $table->string('gateway')->nullable()->comment('stripe, paypal, crypto, zelle, pago_movil, internal');
            $table->string('reference_id')->nullable()->index();
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled'])->default('pending');
            $table->nullableMorphs('related'); // reserva, manual_payment_report, etc.
            $table->json('meta')->nullable();
            $table->text('description')->nullable();
            $table->decimal('balance_before', 12, 2)->nullable();
            $table->decimal('balance_after', 12, 2)->nullable();
            $table->timestamps();

            $table->index(['wallet_id', 'type', 'status']);
            $table->unique(['gateway', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
