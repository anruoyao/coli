<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 160);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_cents');
            $table->char('currency', 3);
            $table->enum('interval', ['month', 'year']);
            $table->json('perks')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'slug']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('membership_plans')->restrictOnDelete();
            $table->enum('status', ['active', 'canceled', 'expired'])->index();
            $table->timestamp('started_at');
            $table->timestamp('current_period_end');
            $table->timestamp('canceled_at')->nullable();
            $table->foreignId('payment_intent_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_flagged')->default(false);
            $table->string('flag_reason', 255)->nullable();
            $table->timestamp('flagged_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'creator_id', 'status']);
            $table->index(['creator_id', 'current_period_end']);
        });

        Schema::create('gift_catalog', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('name', 120);
            $table->string('icon', 120);
            $table->unsignedBigInteger('price_cents');
            $table->char('currency', 3);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['status', 'sort']);
        });

        Schema::create('gift_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('gift_id')->constrained('gift_catalog')->restrictOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->char('currency', 3);
            $table->enum('status', ['pending', 'succeeded', 'failed', 'refunded'])->index();
            $table->foreignId('payment_intent_id')->nullable()->constrained()->nullOnDelete();
            $table->text('message')->nullable();
            $table->boolean('is_flagged')->default(false);
            $table->string('flag_reason', 255)->nullable();
            $table->timestamp('flagged_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
            $table->index(['to_user_id', 'status', 'created_at']);
            $table->index(['from_user_id', 'status', 'created_at']);
            $table->index(['post_id', 'status']);
        });

        DB::table('gift_catalog')->insert([
            ['key' => 'heart', 'name' => 'Heart', 'icon' => '❤️', 'price_cents' => 100, 'currency' => config('app.default_currency', 'USD'), 'status' => 'active', 'sort' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'star', 'name' => 'Star', 'icon' => '⭐', 'price_cents' => 500, 'currency' => config('app.default_currency', 'USD'), 'status' => 'active', 'sort' => 20, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'crown', 'name' => 'Crown', 'icon' => '👑', 'price_cents' => 1000, 'currency' => config('app.default_currency', 'USD'), 'status' => 'active', 'sort' => 30, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_transactions');
        Schema::dropIfExists('gift_catalog');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_plans');
    }
};
