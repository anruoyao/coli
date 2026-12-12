<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->enum('type', ['online', 'offline', 'hybrid']);
            $table->string('location')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->string('registration_url', 2048)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
            $table->index(['status', 'starts_at']);
        });

        Schema::create('contests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('brief')->nullable();
            $table->text('rules')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('entry_deadline');
            $table->enum('status', ['draft', 'submission', 'voting', 'judging', 'completed'])->default('draft');
            $table->enum('judging_mode', ['score', 'rank'])->default('score');
            $table->unsignedSmallInteger('max_entries_per_user')->default(1);
            $table->unsignedTinyInteger('judge_weight')->default(70);
            $table->timestamps();
            $table->index(['event_id', 'status', 'starts_at']);
        });

        Schema::create('contest_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->enum('status', ['pending', 'approved', 'rejected', 'disqualified'])->default('pending');
            $table->decimal('judge_score', 7, 5)->default(0);
            $table->unsignedInteger('public_votes')->default(0);
            $table->decimal('combined_score', 7, 5)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->timestamps();
            $table->unique(['contest_id', 'post_id']);
            $table->index(['contest_id', 'user_id']);
            $table->index(['contest_id', 'rank']);
        });

        Schema::create('contest_judges', function (Blueprint $table) {
            $table->foreignId('contest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('weight')->default(1);
            $table->primary(['contest_id', 'user_id']);
        });

        Schema::create('judge_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('contest_entries')->cascadeOnDelete();
            $table->foreignId('judge_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('score', 4, 2);
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->unique(['entry_id', 'judge_id']);
        });

        Schema::create('contest_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('contest_entries')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['entry_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['contest_votes', 'judge_scores', 'contest_judges', 'contest_entries', 'contests', 'events'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
