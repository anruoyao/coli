<?php

namespace App\Models;

use App\Services\Events\EventMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    public const TYPES = ['online', 'offline', 'hybrid'];

    public const STATUSES = ['draft', 'published', 'archived'];

    protected $fillable = [
        'title', 'slug', 'description', 'cover_media_id', 'type', 'location', 'starts_at',
        'ends_at', 'status', 'registration_url', 'is_featured',
    ];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_featured' => 'boolean'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function cover(): BelongsTo
    {
        return EventMedia::cover($this->belongsTo(Media::class, 'cover_media_id'));
    }

    public function contests(): HasMany
    {
        return $this->hasMany(Contest::class);
    }
}
