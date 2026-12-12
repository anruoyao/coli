<?php

namespace App\Models;

use App\Services\Events\EventMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContestEntry extends Model
{
    public const STATUSES = ['pending', 'approved', 'rejected', 'disqualified'];

    protected $fillable = ['post_id', 'user_id', 'title', 'status'];

    protected $casts = [
        'judge_score' => 'float', 'public_votes' => 'integer', 'combined_score' => 'float', 'rank' => 'integer',
    ];

    protected $attributes = ['status' => 'pending', 'judge_score' => 0, 'public_votes' => 0];

    public function scopeEligible(Builder $query): Builder
    {
        return $query->where('status', 'approved')->whereHas('post', fn (Builder $post) => EventMedia::publicPosts($post));
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(JudgeScore::class, 'entry_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ContestVote::class, 'entry_id');
    }
}
