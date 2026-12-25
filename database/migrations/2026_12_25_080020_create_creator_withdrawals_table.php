<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creator_withdrawals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->decimal('fee', 12, 2)->default(0);
            $table->decimal('to_pay', 12, 2);
            $table->char('currency', 3)->default('CNY');
            $table->string('method', 32);
            $table->text('wechat_account')->nullable();
            $table->text('alipay_account')->nullable();
            $table->text('alipay_real_name')->nullable();
            $table->string('qr_code_path')->nullable();
            $table->string('status', 24)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_reference', 190)->nullable();
            $table->boolean('recipient_verified')->default(false);
            $table->timestamps();
            $table->unsignedTinyInteger('pending_marker')->nullable()->storedAs("IF(status = 'pending', 1, NULL)");
            $table->unique(['user_id', 'pending_marker'], 'creator_withdrawals_one_pending_per_user');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_withdrawals');
    }
};
