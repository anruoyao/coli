<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreatorAnalyticsEvent extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'event_at' => 'datetime',
    ];
}
