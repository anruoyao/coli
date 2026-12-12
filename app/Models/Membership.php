<?php

namespace App\Models;

use App\Enums\Creator\MembershipStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Membership extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'status' => MembershipStatus::class,
        'started_at' => 'datetime',
        'current_period_end' => 'datetime',
        'canceled_at' => 'datetime',
        'is_flagged' => 'boolean',
        'flagged_at' => 'datetime',
    ];

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'plan_id');
    }

    public function paymentIntent(): BelongsTo
    {
        return $this->belongsTo(PaymentIntent::class, 'payment_intent_id');
    }

    public function scopeEntitled(Builder $query, int $userId, int $creatorId): Builder
    {
        return $query->where('user_id', $userId)->where('creator_id', $creatorId)
            ->whereIn('status', [MembershipStatus::ACTIVE, MembershipStatus::CANCELED])
            ->where('current_period_end', '>', now());
    }
}
