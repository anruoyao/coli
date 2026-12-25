<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostReward extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount_minor' => 'integer',
        'notify_in_app' => 'boolean',
        'notify_email' => 'boolean',
        'paid_at' => 'datetime',
    ];

    public function post(): BelongsTo { return $this->belongsTo(Post::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function admin(): BelongsTo { return $this->belongsTo(User::class, 'admin_id'); }
    public function paidBy(): BelongsTo { return $this->belongsTo(User::class, 'paid_by'); }
}
