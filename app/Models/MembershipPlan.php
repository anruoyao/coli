<?php

namespace App\Models;

use App\Enums\Creator\MembershipPlanInterval;
use App\Enums\Creator\MembershipPlanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipPlan extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'price_cents' => 'integer',
        'interval' => MembershipPlanInterval::class,
        'perks' => 'array',
        'status' => MembershipPlanStatus::class,
        'is_featured' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'plan_id');
    }
}
