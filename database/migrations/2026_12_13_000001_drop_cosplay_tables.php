<?php

use App\Database\Configs\Table;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists(Table::COSPLAY_WORKS);
        Schema::dropIfExists(Table::CHARACTER_FOLLOWERS);
        Schema::dropIfExists(Table::CHARACTERS);
        Schema::dropIfExists(Table::SERIES);
    }

    public function down(): void
    {
        // Rollback recreates empty tables with the schema used by the previous release.
        Schema::create(Table::SERIES, function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('aliases')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained(Table::MEDIA)->nullOnDelete();
            $table->string('status')->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
            $this->addCatalogFields($table);
        });

        Schema::create(Table::CHARACTERS, function (Blueprint $table) {
            $table->id();
            $table->foreignId('series_id')->nullable()->constrained(Table::SERIES)->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('aliases')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('avatar_media_id')->nullable()->constrained(Table::MEDIA)->nullOnDelete();
            $table->string('status')->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
            $this->addCatalogFields($table);
        });

        Schema::create(Table::CHARACTER_FOLLOWERS, function (Blueprint $table) {
            $table->foreignId('character_id')->constrained(Table::CHARACTERS)->cascadeOnDelete();
            $table->foreignId('user_id')->constrained(Table::USERS)->cascadeOnDelete();
            $table->unique(['character_id', 'user_id']);
        });

        Schema::create(Table::COSPLAY_WORKS, function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->unique()->constrained(Table::POSTS)->cascadeOnDelete();
            $table->foreignId('character_id')->nullable()->constrained(Table::CHARACTERS)->nullOnDelete();
            $table->foreignId('series_id')->nullable()->constrained(Table::SERIES)->nullOnDelete();
            $table->string('costume_version')->nullable();
            $table->unsignedBigInteger('event_id')->nullable()->index();
            $table->string('event_name')->nullable();
            $table->date('shooting_date')->nullable();
            $table->string('location')->nullable();
            $table->json('credits')->nullable();
            $table->timestamps();
            $table->index(['character_id', 'id']);
            $table->index(['series_id', 'id']);
            $table->boolean('is_flagged')->default(false)->index();
            $table->string('moderation_note', 1000)->nullable();
        });
    }

    private function addCatalogFields(Blueprint $table): void
    {
        $table->string('seo_title')->nullable();
        $table->string('seo_description')->nullable();
        $table->string('seo_keywords')->nullable();
        $table->unsignedInteger('featured_order')->nullable()->index();
    }
};
