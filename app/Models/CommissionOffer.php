<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionOffer extends Model
{
    protected $guarded = [];

    protected $casts = [
        'price_cents' => 'integer',
        'delivery_days' => 'integer',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(CommissionRequest::class, 'request_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function order(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CommissionOrder::class, 'offer_id');
    }
}
