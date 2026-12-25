<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreatorWithdrawal extends Model
{
    protected $guarded = ['id'];

    protected $hidden = [
        'wechat_account', 'alipay_account', 'alipay_real_name', 'qr_code_path',
        'reviewed_by', 'recipient_verified',
    ];

    protected $casts = [
        'wechat_account' => 'encrypted',
        'alipay_account' => 'encrypted',
        'alipay_real_name' => 'encrypted',
        'recipient_verified' => 'boolean',
        'reviewed_at' => 'immutable_datetime',
        'paid_at' => 'immutable_datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class, 'wallet_transaction_id');
    }
}
