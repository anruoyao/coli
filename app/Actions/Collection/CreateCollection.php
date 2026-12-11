<?php

namespace App\Actions\Collection;

use App\Enums\Collection\CollectionStatus;
use App\Events\User\Collection\CollectionPublished;
use App\Models\Collection;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateCollection
{
    public function execute(User $owner, array $attributes): Collection
    {
        Gate::forUser($owner)->authorize('create', Collection::class);

        for ($attempt = 1; ; $attempt++) {
            try {
                $collection = new Collection($attributes);
                $collection->owner()->associate($owner);

                if ($collection->status === CollectionStatus::PUBLISHED) {
                    Gate::forUser($owner)->authorize('publish', $collection);
                }

                DB::transaction(fn () => $collection->save());
                break;
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 3) {
                    throw $exception;
                }
            }
        }

        if ($collection->status === CollectionStatus::PUBLISHED) {
            CollectionPublished::dispatch($collection);
        }

        return $collection;
    }
}
