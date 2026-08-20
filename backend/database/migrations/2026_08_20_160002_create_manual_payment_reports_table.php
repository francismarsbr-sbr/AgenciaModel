<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manual_payment_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->enum('method', ['zelle', 'pago_movil']);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('USD');
            $table->string('reference_number');
            $table->string('sender_name')->nullable();
            $table->string('sender_phone')->nullable()->comment('Teléfono origen (pago móvil)');
            $table->string('sender_bank')->nullable();
            $table->string('destination_phone')->nullable()->comment('Teléfono destino agencia');
            $table->string('destination_bank')->nullable();
            $table->string('destination_id')->nullable()->comment('Cédula/RIF destino');
            $table->date('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('proof_path')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->timestamps();

            $table->index(['method', 'status']);
            $table->unique(['method', 'reference_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_payment_reports');
    }
};
