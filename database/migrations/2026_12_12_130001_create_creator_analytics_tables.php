<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_view_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->char('unique_key', 64)->unique();
            $table->timestamp('event_at');
            $table->index(['post_id', 'date'], 'post_view_events_daily_idx');
            $table->index(['date', 'event_at'], 'post_view_events_date_idx');
        });

        Schema::create('profile_view_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->char('unique_key', 64)->unique();
            $table->timestamp('event_at');
            $table->index(['user_id', 'date'], 'profile_view_events_daily_idx');
        });

        Schema::create('creator_analytics_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 20);
            $table->char('unique_key', 64)->unique();
            $table->timestamp('event_at');
            $table->index(['post_id', 'event_type', 'event_at'], 'creator_events_post_idx');
            $table->index(['user_id', 'event_type', 'event_at'], 'creator_events_user_idx');
        });

        Schema::create('post_stats_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('likes')->default(0);
            $table->unsignedBigInteger('comments')->default(0);
            $table->unsignedBigInteger('shares')->default(0);
            $table->char('unique_key', 64)->unique();
            $table->timestamps();
            $table->unique(['post_id', 'date'], 'post_stats_daily_post_date_unique');
            $table->index(['date', 'post_id'], 'post_stats_daily_date_idx');
        });

        Schema::create('user_stats_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('profile_views')->default(0);
            $table->bigInteger('followers_delta')->default(0);
            $table->unsignedBigInteger('posts_count')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'date'], 'user_stats_daily_user_date_unique');
            $table->index(['date', 'user_id'], 'user_stats_daily_date_idx');
        });

        Schema::create('analytics_aggregation_runs', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->timestamp('aggregated_at');
            $table->unsignedBigInteger('post_rows')->default(0);
            $table->unsignedBigInteger('user_rows')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_aggregation_runs');
        Schema::dropIfExists('user_stats_daily');
        Schema::dropIfExists('post_stats_daily');
        Schema::dropIfExists('creator_analytics_events');
        Schema::dropIfExists('profile_view_events');
        Schema::dropIfExists('post_view_events');
    }
};
