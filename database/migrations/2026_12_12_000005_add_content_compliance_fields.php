<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->enum('content_rating', ['general', 'sensitive', 'nsfw'])->default('general')->after('is_sensitive');
            $table->boolean('ai_generated')->default(false)->after('is_ai_generated');
            $table->index('content_rating', 'posts_content_rating_idx');
            $table->index('ai_generated', 'posts_ai_generated_idx');
        });

        DB::table('posts')->where('is_sensitive', true)->update(['content_rating' => 'sensitive']);
        DB::table('posts')->where('is_ai_generated', true)->update(['ai_generated' => true]);

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('age_verified_at')->nullable()->after('email_verified_at');
        });

        Schema::table('user_privacy_settings', function (Blueprint $table) {
            $table->boolean('show_sensitive_content')->default(true)->after('search_privacy');
        });
    }

    public function down(): void
    {
        Schema::table('user_privacy_settings', function (Blueprint $table) {
            $table->dropColumn('show_sensitive_content');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('age_verified_at');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex('posts_content_rating_idx');
            $table->dropIndex('posts_ai_generated_idx');
            $table->dropColumn(['content_rating', 'ai_generated']);
        });
    }
};
