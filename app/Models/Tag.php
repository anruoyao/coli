<?php

namespace App\Models;

use App\Database\Configs\Table;
use App\Enums\Tag\TagStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tag extends Model
{
    use HasFactory;

    public $table = Table::TAGS;

    protected $guarded = [];

    protected $with = ['aliases'];

    protected $casts = [
        'status' => TagStatus::class,
        'is_featured' => 'boolean',
        'posts_count' => 'integer',
        'followers_count' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', TagStatus::ACTIVE);
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(TagAlias::class);
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, Table::POST_TAG)->using(PostTag::class)->withTimestamps();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, Table::TAG_FOLLOWS)->using(TagFollow::class)->withTimestamps();
    }
}
