<?php

use App\Database\Configs\Table;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Table::POSTS, function (Blueprint $table) {
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('license', 32)->nullable();
            $table->json('shot_metadata')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table(Table::POSTS, function (Blueprint $table) {
            $table->dropColumn(['scheduled_at', 'published_at', 'license', 'shot_metadata']);
        });
    }
};
