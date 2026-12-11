<?php

namespace App\Models;

use App\Database\Configs\Table;
use App\Enums\Cosplay\EntryStatus;
use App\Models\Traits\Cosplay\HasEntryIdentity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Character extends Model
{
    use HasEntryIdentity, SoftDeletes;

    protected $table = Table::CHARACTERS;

    protected $fillable = ['series_id', 'name', 'slug', 'aliases', 'description', 'seo_title', 'seo_description', 'seo_keywords', 'featured_order', 'avatar_media_id', 'status'];

    protected $attributes = ['status' => 'active', 'aliases' => '[]'];

    protected $casts = ['aliases' => 'array', 'featured_order' => 'integer', 'status' => EntryStatus::class, 'is_following' => 'boolean'];

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    public function works(): HasMany
    {
        return $this->hasMany(CosplayWork::class);
    }

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'avatar_media_id')->cosplayEntryImage();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, Table::CHARACTER_FOLLOWERS)->using(CharacterFollower::class);
    }
}
