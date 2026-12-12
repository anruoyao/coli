<?php

use App\Database\Configs\Table;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Table::POST_DRAFTS, function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained(Table::USERS)->cascadeOnDelete();
            $table->string('key', 128);
            $table->json('payload');
            $table->foreignId('post_id')->nullable()->constrained(Table::POSTS)->nullOnDelete();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['user_id', 'key']);
            $table->index(['user_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Table::POST_DRAFTS);
    }
};
