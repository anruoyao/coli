<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JudgeScore extends Model
{
    protected $fillable = ['judge_id', 'score', 'comment'];

    protected $casts = ['score' => 'float'];
}
