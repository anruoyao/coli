<?php

namespace App\Models;

use App\Enums\Payment\RefundStatus;
use Illuminate\Database\Eloquent\Model;

class PaymentRefund extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'integer',
        'status' => RefundStatus::class,
        'metadata' => 'array',
    ];
}
