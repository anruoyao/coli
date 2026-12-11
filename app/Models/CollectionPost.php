<?php

namespace App\Models;

use App\Database\Configs\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class CollectionPost extends Pivot
{
    public $table = Table::COLLECTION_POST;

    public $incrementing = true;

    protected $casts = ['position' => 'integer'];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
