<?php

namespace App\Models;

use App\Database\Configs\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CosplayWork extends Model
{
    protected $table = Table::COSPLAY_WORKS;

    protected $fillable = [
        'post_id', 'character_id', 'series_id', 'costume_version', 'event_id', 'event_name', 'shooting_date', 'location', 'credits',
    ];

    protected $attributes = ['credits' => '[]'];

    protected $casts = ['credits' => 'array', 'shooting_date' => 'date', 'is_flagged' => 'boolean'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }
}
