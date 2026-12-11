<?php

namespace App\Actions\Collection;

use App\Enums\Collection\CollectionStatus;
use App\Events\User\Collection\CollectionPublished;
use App\Models\Collection;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateCollection
{
    public function execute(User $actor, Collection $collection, array $attributes): Collection
    {
        return DB::transaction(function () use ($actor, $collection, $attributes) {
            $collection = Collection::lockForUpdate()->findOrFail($collection->id);
            $gate = Gate::forUser($actor);
            $gate->authorize('update', $collection);
            if (array_key_exists('settings', $attributes)) {
                $moderationKeys = ['moderation_action', 'moderation_reason', 'moderated_at'];
                $attributes['settings'] = Arr::except($attributes['settings'] ?? [], $moderationKeys)
                    + Arr::only($collection->settings ?? [], $moderationKeys);
            }
            $collection->fill($attributes);

            $publishing = $collection->isDirty('status') && $collection->status === CollectionStatus::PUBLISHED;
            if ($publishing) {
                if ($collection->moderation_rejected_at) {
                    throw ValidationException::withMessages(['status' => 'This collection requires moderation approval before it can be published.']);
                }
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
