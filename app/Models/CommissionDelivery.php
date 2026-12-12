<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionDelivery extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $casts = [
        'files' => 'array',
        'created_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(CommissionOrder::class, 'order_id');
    }
}
