<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('model_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('rate_per_minute', 10, 2);
            $table->enum('status', ['scheduled', 'active', 'ended', 'cancelled'])->default('scheduled');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->unsignedInteger('prepaid_minutes')->default(5);
            $table->decimal('held_amount', 12, 2)->default(0);
            $table->decimal('billed_amount', 12, 2)->default(0);
            $table->decimal('tips_amount', 12, 2)->default(0);
            $table->unsignedInteger('billed_minutes')->default(0);
            $table->string('hold_reference')->nullable()->index();
            $table->string('room_code', 32)->unique();
            $table->string('end_reason')->nullable();
            $table->timestamp('last_billed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'last_billed_at']);
            $table->index(['client_id', 'status']);
            $table->index(['model_id', 'status']);
        });

        Schema::create('video_session_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_session_id')->constrained('video_sessions')->cascadeOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', [
                'deposit_hold',
                'minute_charge',
                'tip',
                'hold_release',
                'refund',
            ]);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('USD');
            $table->string('reference_id')->nullable()->index();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['video_session_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_session_transactions');
        Schema::dropIfExists('video_sessions');
    }
};
