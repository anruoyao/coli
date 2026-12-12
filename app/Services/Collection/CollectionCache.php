<?php

namespace App\Services\Collection;

use App\Models\Collection;
use Illuminate\Support\Facades\Cache;

class CollectionCache
{
    public function forget(Collection ...$collections): void
    {
        foreach ($collections as $collection) {
            Cache::forget('collection:'.$collection->id);
            Cache::forget('collection:slug:'.$collection->slug);
            Cache::forget('collections:user:'.$collection->user_id);
        }
    }
}
