<?php

use App\Database\Configs\Table;
use App\Enums\Tag\TagStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Table::TAGS, function (Blueprint $table) {
            $table->id();
            $table->string('name', 30);
            $table->string('slug', 80)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('posts_count')->default(0);
            $table->unsignedInteger('followers_count')->default(0);
            $table->boolean('is_featured')->default(false)->index();
            $table->enum('status', array_column(TagStatus::cases(), 'value'))->default(TagStatus::ACTIVE->value)->index();
            $table->timestamps();
            $table->index('name');
        });

        Schema::create(Table::POST_TAG, function (Blueprint $table) {
            $table->foreignId('post_id')->constrained(Table::POSTS)->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained(Table::TAGS)->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['post_id', 'tag_id']);
            $table->index('tag_id');
        });

        Schema::create(Table::TAG_FOLLOWS, function (Blueprint $table) {
            $table->foreignId('user_id')->constrained(Table::USERS)->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained(Table::TAGS)->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'tag_id']);
            $table->index('tag_id');
        });

        Schema::create('tag_aliases', function (Blueprint $table) {
            $table->id();
            $table->string('name', 30)->unique();
            $table->string('slug', 80)->unique();
            $table->foreignId('tag_id')->constrained(Table::TAGS)->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tag_aliases');
        Schema::dropIfExists(Table::TAG_FOLLOWS);
        Schema::dropIfExists(Table::POST_TAG);
        Schema::dropIfExists(Table::TAGS);
    }
};
