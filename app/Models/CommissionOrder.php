<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CommissionOrder extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount_cents' => 'integer',
        'platform_fee_cents' => 'integer',
        'delivered_at' => 'datetime',
        'accepted_at' => 'datetime',
        'auto_release_at' => 'datetime',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(CommissionRequest::class, 'request_id');
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(CommissionOffer::class, 'offer_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function paymentIntent(): BelongsTo
    {
        return $this->belongsTo(PaymentIntent::class, 'payment_intent_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(CommissionDelivery::class, 'order_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(CommissionReview::class, 'order_id');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(CommissionDispute::class, 'order_id');
    }
}
