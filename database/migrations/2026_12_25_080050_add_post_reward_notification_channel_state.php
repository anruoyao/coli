<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_rewards', function (Blueprint $table): void {
            $table->timestamp('notification_in_app_sent_at')->nullable()->after('notification_attempts');
            $table->timestamp('notification_email_sent_at')->nullable()->after('notification_in_app_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('post_rewards', function (Blueprint $table): void {
            $table->dropColumn(['notification_in_app_sent_at', 'notification_email_sent_at']);
        });
    }
};
