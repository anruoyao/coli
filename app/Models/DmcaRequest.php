<?php

namespace App\Models;

use App\Enums\Compliance\DmcaStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DmcaRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'good_faith' => 'boolean',
        'status' => DmcaStatus::class,
        'handled_at' => 'datetime',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
