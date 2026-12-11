<?php

namespace App\Actions\Cosplay;

use App\Database\Configs\Table;
use App\Models\Character;
use App\Models\Series;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageEntries
{
    public function save(string $model, ?int $id, array $data): Character|Series
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($model, $id, $data) {
                    $entry = $id === null ? new $model() : $model::lockForUpdate()->findOrFail($id);
                    if (isset($data['series_id']) && ! Series::sharedLock()->find($data['series_id'])) {
                        throw ValidationException::withMessages(['series_id' => 'The selected series is unavailable.']);
                    }

                    $entry->fill($data)->save();

                    if ($entry instanceof Character && $entry->wasChanged('series_id') && $entry->series_id !== null) {
                        $entry->works()->update(['series_id' => $entry->series_id]);
                    }

                    return $entry;
                }, 3);
            } catch (UniqueConstraintViolationException $exception) {
                // A concurrent insert can claim the slug after the availability check.
                if ($attempt === 3) {
                    throw $exception;
                }
            }
        }
    }

    public function merge(string $model, int $sourceId, int $targetId): Character|Series
    {
        if ($sourceId === $targetId) {
            throw ValidationException::withMessages(['target_id' => 'Select a different target entry.']);
        }

        return DB::transaction(function () use ($model, $sourceId, $targetId) {
            $entries = $model::whereKey([$sourceId, $targetId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $entries->get($sourceId);
            $target = $entries->get($targetId);
            abort_unless($source, 404);
            if (! $target) {
                throw ValidationException::withMessages(['target_id' => 'The target entry is unavailable.']);
            }

            if ($target instanceof Character) {
                $updates = ['character_id' => $target->id];
                if ($target->series_id !== null) {
                    $updates['series_id'] = $target->series_id;
                }
                $source->works()->update($updates);
                $this->mergeFollowers($source, $target);
            } else {
                $source->characters()->withTrashed()->lockForUpdate()->eachById(function (Character $character) use ($target) {
                    $character->update(['series_id' => $target->id]);
                });
                $source->works()->update(['series_id' => $target->id]);
            }

            $target->aliases = array_values(array_filter(array_merge(
                $target->aliases ?? [], $source->aliases ?? [], [$source->name, $source->slug]
            ), fn (string $alias) => $alias !== $target->name && $alias !== $target->slug));
            $target->save();
            $source->delete();

            return $target;
        }, 3);
    }

    private function mergeFollowers(Character $source, Character $target): void
    {
        $followers = DB::table(Table::CHARACTER_FOLLOWERS)->where('character_id', $source->id);
        $followers->chunkById(500, function ($memberships) use ($target) {
            DB::table(Table::CHARACTER_FOLLOWERS)->upsert(
                $memberships->map(fn ($membership) => [
                    'character_id' => $target->id,
                    'user_id' => $membership->user_id,
                ])->all(),
                ['character_id', 'user_id'],
                ['user_id'],
            );
        }, 'user_id');
        $followers->delete();
    }
}
