<?php

namespace App\Models;

use App\Database\Configs\Table;
use Illuminate\Database\Eloquent\Model;

class PostDraft extends Model
{
    public $table = Table::POST_DRAFTS;

    public $timestamps = false;

    public $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'updated_at' => 'datetime',
        'client_updated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
