<?php

namespace App\Actions\Collection;

use App\Enums\Collection\CollectionStatus;
use App\Events\User\Collection\CollectionPublished;
use App\Models\Collection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateCollection
{
    public function execute(User $actor, Collection $collection, array $attributes): Collection
    {
        return DB::transaction(function () use ($actor, $collection, $attributes) {
            $collection = Collection::lockForUpdate()->findOrFail($collection->id);
            $gate = Gate::forUser($actor);
            $gate->authorize('update', $collection);
            $collection->fill($attributes);

            $publishing = $collection->isDirty('status') && $collection->status === CollectionStatus::PUBLISHED;
            if ($publishing) {
                $gate->authorize('publish', $collection);
            }

            $collection->save();

            if ($publishing) {
                CollectionPublished::dispatch($collection);
            }

            return $collection;
        }, 3);
    }
}
