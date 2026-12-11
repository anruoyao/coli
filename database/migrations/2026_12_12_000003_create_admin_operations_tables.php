<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_role_permissions', function (Blueprint $table) {
            $table->string('role', 30)->primary();
            $table->json('permissions');
            $table->unsignedBigInteger('version')->default(0);
        });

        Schema::create('admin_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('state', 20)->default('pending')->index();
            $table->json('payload');
            $table->timestamps();
        });

        Schema::create('admin_account_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('message');
            $table->string('status', 20)->default('pending');
            $table->text('resolution')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('user_activity_days', function (Blueprint $table) {
            $table->date('day');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['day', 'user_id']);
        });

        Schema::create('webhook_delivery_summaries', function (Blueprint $table) {
            $table->dateTime('minute');
            $table->string('provider', 20);
            $table->unsignedSmallInteger('http_status');
            $table->unsignedBigInteger('deliveries')->default(1);
            $table->primary(['minute', 'provider', 'http_status'], 'webhook_delivery_summary_key');
        });

        Schema::table('admin_config_change_logs', function (Blueprint $table) {
            $table->string('subject_type', 30)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->index(['subject_type', 'subject_id', 'id'], 'admin_audit_subject_idx');
            $table->index(['config_key', 'id'], 'admin_audit_area_idx');
        });

        foreach (['posts', 'collections'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->timestamp('moderation_queued_at')->nullable()->index();
            });
        }

        Schema::table('reports', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'reports_queue_idx');
            $table->index(['reportable_type', 'reportable_id', 'reporter_id'], 'reports_target_idx');
        });
        foreach (['users', 'posts', 'comments', 'payments'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->index('created_at', $name.'_admin_date_idx'));
        }
    }

    public function down(): void
    {
        foreach (['users', 'posts', 'comments', 'payments'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropIndex($name.'_admin_date_idx'));
        }
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex('reports_queue_idx');
            $table->dropIndex('reports_target_idx');
        });
        foreach (['posts', 'collections'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->dropIndex($name.'_moderation_queued_at_index');
                $table->dropColumn('moderation_queued_at');
            });
        }
        Schema::table('admin_config_change_logs', function (Blueprint $table) {
            $table->dropIndex('admin_audit_subject_idx');
            $table->dropIndex('admin_audit_area_idx');
            $table->dropColumn(['subject_type', 'subject_id']);
        });
        foreach (['webhook_delivery_summaries', 'user_activity_days', 'admin_account_appeals', 'admin_reviews', 'admin_role_permissions'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
