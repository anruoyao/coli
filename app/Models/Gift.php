<?php

namespace App\Models;

use App\Enums\Creator\GiftStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gift extends Model
{
    protected $table = 'gift_catalog';
    protected $guarded = ['id'];

    protected $casts = [
        'price_cents' => 'integer',
        'status' => GiftStatus::class,
        'sort' => 'integer',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(GiftTransaction::class, 'gift_id');
    }
}
