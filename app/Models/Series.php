<?php

namespace App\Models;

use App\Database\Configs\Table;
use App\Enums\Cosplay\EntryStatus;
use App\Models\Traits\Cosplay\HasEntryIdentity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Series extends Model
{
    use HasEntryIdentity, SoftDeletes;

    protected $table = Table::SERIES;

    protected $fillable = ['name', 'slug', 'aliases', 'description', 'seo_title', 'seo_description', 'seo_keywords', 'featured_order', 'cover_media_id', 'status'];

    protected $attributes = ['status' => 'active', 'aliases' => '[]'];

    protected $casts = ['aliases' => 'array', 'featured_order' => 'integer', 'status' => EntryStatus::class];

    public function characters(): HasMany
    {
        return $this->hasMany(Character::class);
    }

    public function works(): HasMany
    {
        return $this->hasMany(CosplayWork::class);
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id')->cosplayEntryImage();
    }
}
