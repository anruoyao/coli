<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_moderation_decisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->string('entrypoint', 32);
            $table->string('decision', 16);
            $table->json('rule_ids');
            $table->string('rule_version', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['post_id', 'created_at']);
            $table->index(['entrypoint', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_moderation_decisions');
    }
};
