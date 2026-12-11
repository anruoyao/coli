<?php

use App\Database\Configs\Table;
use App\Enums\Collection\CollectionStatus;
use App\Enums\Collection\CollectionVisibility;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Table::COLLECTIONS, function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained(Table::USERS)->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained(Table::MEDIA)->nullOnDelete();
            $table->enum('visibility', array_column(CollectionVisibility::cases(), 'value'))
                ->default(CollectionVisibility::PRIVATE->value)->index();
            $table->enum('status', array_column(CollectionStatus::cases(), 'value'))
                ->default(CollectionStatus::DRAFT->value)->index();
            $table->unsignedInteger('posts_count')->default(0);
            $table->unsignedInteger('followers_count')->default(0);
            $table->timestamp('published_at')->nullable()->index();
            $table->json('settings')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description')->nullable();
            $table->string('seo_keywords')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('user_id');
        });

        Schema::create(Table::COLLECTION_POST, function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained(Table::COLLECTIONS)->cascadeOnDelete();
            $table->foreignId('post_id')->constrained(Table::POSTS)->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['collection_id', 'post_id']);
            $table->index('post_id');
            $table->index(['collection_id', 'position']);
        });

        Schema::create(Table::COLLECTION_FOLLOWERS, function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained(Table::COLLECTIONS)->cascadeOnDelete();
            $table->foreignId('user_id')->constrained(Table::USERS)->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['collection_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Table::COLLECTION_FOLLOWERS);
        Schema::dropIfExists(Table::COLLECTION_POST);
        Schema::dropIfExists(Table::COLLECTIONS);
    }
};
