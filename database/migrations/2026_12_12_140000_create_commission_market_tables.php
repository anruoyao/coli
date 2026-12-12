<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('brief');
            $table->json('reference_media')->nullable();
            $table->unsignedBigInteger('budget_min')->nullable();
            $table->unsignedBigInteger('budget_max')->nullable();
            $table->char('currency', 3);
            $table->date('deadline')->nullable();
            $table->string('category', 100)->nullable();
            $table->enum('status', ['open', 'matched', 'in_progress', 'delivered', 'completed', 'cancelled', 'disputed'])->default('open');
            $table->timestamps();
            $table->index(['status', 'category', 'created_at']);
            $table->index(['status', 'deadline']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('commission_offers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('request_id')->constrained('commission_requests')->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('price_cents');
            $table->char('currency', 3);
            $table->text('message');
            $table->unsignedSmallInteger('delivery_days');
            $table->enum('status', ['pending', 'accepted', 'rejected', 'withdrawn'])->default('pending');
            $table->timestamps();
            $table->unique(['request_id', 'creator_id']);
            $table->index(['request_id', 'status']);
        });

        Schema::create('commission_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('request_id')->unique()->constrained('commission_requests')->restrictOnDelete();
            $table->foreignId('offer_id')->unique()->constrained('commission_offers')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->unsignedBigInteger('platform_fee_cents');
            $table->enum('status', ['escrowed', 'delivered', 'accepted', 'released', 'refunded', 'disputed'])->default('escrowed');
            $table->foreignId('payment_intent_id')->unique()->constrained('payment_intents')->restrictOnDelete();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('auto_release_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'auto_release_at']);
            $table->index(['client_id', 'status']);
            $table->index(['creator_id', 'status']);
        });

        Schema::create('commission_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('commission_orders')->cascadeOnDelete();
            $table->text('message');
            $table->json('files')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['order_id', 'created_at']);
        });

        Schema::create('commission_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('commission_orders')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment');
            $table->timestamps();
        });

        Schema::create('commission_disputes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained('commission_orders')->cascadeOnDelete();
            $table->foreignId('opened_by')->constrained('users')->cascadeOnDelete();
            $table->text('reason');
            $table->string('status', 20)->default('open');
            $table->unsignedBigInteger('release_amount_cents')->nullable();
            $table->text('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_disputes');
        Schema::dropIfExists('commission_reviews');
        Schema::dropIfExists('commission_deliveries');
        Schema::dropIfExists('commission_orders');
        Schema::dropIfExists('commission_offers');
        Schema::dropIfExists('commission_requests');
    }
};
