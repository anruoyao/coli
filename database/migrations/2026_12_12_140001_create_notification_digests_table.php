<?php

use App\Database\Configs\Table;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_digests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained(Table::USERS)->cascadeOnDelete();
            $table->date('date');
            $table->string('period', 8);
            $table->json('payload');
            $table->string('status', 12);
            $table->timestamps();
            $table->unique(['user_id', 'period', 'date']);
        });

        Schema::table('notification_batches', function (Blueprint $table) {
            $table->index(['source_time', 'notifiable_id'], 'ntf_batch_period');
        });
    }

    public function down(): void
    {
        Schema::table('notification_batches', fn (Blueprint $table) => $table->dropIndex('ntf_batch_period'));
        Schema::dropIfExists('notification_digests');
    }
};
