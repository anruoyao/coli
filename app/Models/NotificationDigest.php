<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationDigest extends Model
{
    protected $guarded = [];

    protected $casts = ['date' => 'date', 'payload' => 'array'];
}
