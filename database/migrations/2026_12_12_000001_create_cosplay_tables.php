<?php

use App\Database\Configs\Table;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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
        });

        Schema::create(Table::CREDIT_ROLES, function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
        });

        DB::table(Table::CREDIT_ROLES)->insert([
            ['key' => 'photographer', 'name' => 'Photographer', 'sort_order' => 0],
            ['key' => 'makeup', 'name' => 'Makeup', 'sort_order' => 1],
            ['key' => 'retouch', 'name' => 'Retouch', 'sort_order' => 2],
            ['key' => 'props', 'name' => 'Props', 'sort_order' => 3],
            ['key' => 'model', 'name' => 'Model', 'sort_order' => 4],
            ['key' => 'assistant', 'name' => 'Assistant', 'sort_order' => 5],
        ]);

        Schema::create(Table::CHARACTER_FOLLOWERS, function (Blueprint $table) {
            $table->foreignId('character_id')->constrained(Table::CHARACTERS)->cascadeOnDelete();
            $table->foreignId('user_id')->constrained(Table::USERS)->cascadeOnDelete();
            $table->unique(['character_id', 'user_id']);
        });
    }

    public function down(): void
    {
        throw new LogicException('The cosplay tables migration is forward-only.');
    }
};
