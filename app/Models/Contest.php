<?php

namespace App\Models;

use App\Services\Events\EventMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contest extends Model
{
    public const STATUSES = ['draft', 'submission', 'voting', 'judging', 'completed'];

    public const JUDGING_MODES = ['score', 'rank'];

    protected $fillable = [
        'event_id', 'title', 'slug', 'brief', 'rules', 'cover_media_id', 'starts_at', 'ends_at',
        'entry_deadline', 'status', 'judging_mode', 'max_entries_per_user', 'judge_weight',
    ];

    protected $casts = [
        'starts_at' => 'datetime', 'ends_at' => 'datetime', 'entry_deadline' => 'datetime',
        'max_entries_per_user' => 'integer', 'judge_weight' => 'integer',
    ];

    protected $attributes = ['status' => 'draft', 'judging_mode' => 'score', 'max_entries_per_user' => 1, 'judge_weight' => 70];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', '!=', 'draft')->whereHas('event', fn (Builder $event) => $event->published());
    }

    public function acceptsEntries(): bool
    {
        $now = now();

        return $this->status === 'submission' && $now->gte($this->starts_at)
            && $now->lt($this->entry_deadline) && $now->lt($this->ends_at);
    }

    public function acceptsVotes(): bool
    {
        return $this->isOpenFor('voting');
    }

    public function acceptsScores(): bool
    {
        return $this->isOpenFor('judging');
    }

    private function isOpenFor(string $status): bool
    {
        $now = now();

        return $this->status === $status && $now->gte($this->entry_deadline) && $now->lt($this->ends_at);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function cover(): BelongsTo
    {
        return EventMedia::cover($this->belongsTo(Media::class, 'cover_media_id'));
    }

    public function entries(): HasMany
    {
        return $this->hasMany(ContestEntry::class);
    }

    public function judges(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'contest_judges')->withPivot('weight');
    }
}
