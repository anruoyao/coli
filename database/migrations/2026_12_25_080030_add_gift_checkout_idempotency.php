<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gift_transactions', function (Blueprint $table) {
            $table->uuid('idempotency_key')->nullable();
            $table->unique(['from_user_id', 'idempotency_key'], 'gifts_sender_idempotency_unique');
        });
    }

    public function down(): void
    {
        Schema::table('gift_transactions', function (Blueprint $table) {
            $table->dropUnique('gifts_sender_idempotency_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
