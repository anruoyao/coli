<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->string('priority', 12)->default('normal');
            $table->timestamp('due_at')->nullable();
            $table->index(['status', 'due_at'], 'reports_sla_queue_idx');
        });

        DB::table('reports')->whereNull('due_at')->orderBy('id')->chunkById(500, function ($reports) {
            foreach ($reports as $report) {
                DB::table('reports')->where('id', $report->id)->update([
                    'due_at' => Carbon::parse($report->created_at)->addHours(48),
                ]);
            }
        });

        Schema::create('appeal_tickets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('subject', 180);
            $table->text('message');
            $table->string('status', 20)->default('open');
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'updated_at'], 'appeal_tickets_queue_idx');
            $table->index(['user_id', 'created_at'], 'appeal_tickets_user_idx');
        });

        Schema::create('appeal_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('appeal_tickets')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_type', 12);
            $table->text('message');
            $table->timestamps();
            $table->index(['ticket_id', 'id'], 'appeal_messages_thread_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appeal_messages');
        Schema::dropIfExists('appeal_tickets');
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex('reports_sla_queue_idx');
            $table->dropColumn(['priority', 'due_at']);
        });
    }
};
