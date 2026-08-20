<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('model_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reserva_id')->nullable()->unique()->constrained('reservas')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('USD');
            $table->enum('status', [
                'requested',
                'accepted',
                'in_progress',
                'completed',
                'disputed',
                'cancelled',
            ])->default('requested');
            $table->string('verification_code', 6)->nullable();
            $table->timestamp('verification_code_generated_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->decimal('agency_commission_percent', 5, 2)->default(0);
            $table->decimal('agency_fee_amount', 12, 2)->default(0);
            $table->decimal('model_payout_amount', 12, 2)->default(0);
            $table->boolean('funds_held')->default(false);
            $table->boolean('funds_settled')->default(false);
            $table->string('escrow_hold_reference')->nullable()->index();
            $table->string('escrow_release_reference')->nullable()->index();
            $table->text('dispute_reason')->nullable();
            $table->enum('dispute_opened_by', ['client', 'model'])->nullable();
            $table->enum('dispute_resolution', ['refund_client', 'release_model'])->nullable();
            $table->foreignId('dispute_resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dispute_resolved_at')->nullable();
            $table->text('dispute_notes')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'status']);
            $table->index(['model_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
