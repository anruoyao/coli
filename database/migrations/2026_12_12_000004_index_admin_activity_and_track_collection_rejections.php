<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->index('last_active', 'users_last_active_idx'));
        Schema::table('reactions', fn (Blueprint $table) => $table->index(['reactable_id', 'reactable_type'], 'reactions_target_idx'));
        Schema::table('collections', fn (Blueprint $table) => $table->timestamp('moderation_rejected_at')->nullable());
        DB::table('collections')->where('status', 'archived')->where('settings->moderation_action', 'rejected')
            ->update(['moderation_rejected_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('collections', fn (Blueprint $table) => $table->dropColumn('moderation_rejected_at'));
        Schema::table('reactions', fn (Blueprint $table) => $table->dropIndex('reactions_target_idx'));
        Schema::table('users', fn (Blueprint $table) => $table->dropIndex('users_last_active_idx'));
    }
};
