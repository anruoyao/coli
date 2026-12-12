<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_intents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gateway', 64);
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->enum('status', ['creating', 'pending', 'succeeded', 'failed', 'canceled', 'expired', 'partially_refunded', 'refunded']);
            $table->string('reference', 191)->nullable()->unique();
            $table->text('client_secret')->nullable();
            $table->string('description');
            $table->json('metadata');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['status', 'expires_at']);
            $table->index(['gateway', 'status', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('payment_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_intent_id')->constrained();
            $table->uuid('operation_id')->unique();
            $table->string('gateway_refund_id', 191)->nullable();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->enum('status', ['pending', 'succeeded', 'failed']);
            $table->string('reason');
            $table->json('metadata');
            $table->timestamps();
            $table->unique(['payment_intent_id', 'gateway_refund_id']);
            $table->index('gateway_refund_id');
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_intent_id')->nullable()->constrained();
            $table->string('gateway', 64);
            $table->string('event_id', 191);
            $table->string('type', 191);
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->enum('status', ['received', 'processed', 'ignored', 'rejected']);
            $table->text('error')->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'event_id']);
            $table->index(['gateway', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payment_refunds');
        Schema::dropIfExists('payment_intents');
    }
};
