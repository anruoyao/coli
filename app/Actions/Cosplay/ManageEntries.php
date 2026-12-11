<?php

namespace App\Actions\Cosplay;

use App\Database\Configs\Table;
use App\Enums\Cosplay\EntryStatus;
use App\Models\AdminConfigChangeLog;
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

                    $before = $id === null ? null : $entry->getAttributes();
                    abort_if(config('admin_operations.dual_review') && $entry instanceof Character
                        && $entry->status === EntryStatus::DRAFT && isset($data['status']) && $data['status'] !== EntryStatus::DRAFT->value,
                        409, 'Decide this character review in the moderation workbench.');

                    $entry->fill($data)->save();

                    if ($entry instanceof Character && $entry->wasChanged('series_id') && $entry->series_id !== null) {
                        $entry->works()->update(['series_id' => $entry->series_id]);
                    }

                    AdminConfigChangeLog::record('cosplay', $id === null ? 'created' : 'updated', [
                        'catalog' => $entry->getTable(), 'entry_id' => $entry->id, 'before' => $before, 'after' => $entry->getAttributes(),
                    ], $entry instanceof Character ? 'character' : 'series', $entry->id);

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

    public function preview(Character|Series $source, Character|Series $target): array
    {
        return [
            'source_id' => $source->id,
            'target_id' => $target->id,
            'source_name' => $source->name,
            'target_name' => $target->name,
            'source_works' => $source->works()->count(),
            'target_works' => $target->works()->count(),
            'source_characters' => $source instanceof Series ? $source->characters()->withTrashed()->count() : null,
            'aliases' => array_values(array_unique(array_filter(array_merge(
                $target->aliases ?? [], $source->aliases ?? [], [$source->name, $source->slug]
            ), fn (string $alias) => $alias !== $target->name && $alias !== $target->slug))),
        ];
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

            abort_if(config('admin_operations.dual_review') && $source instanceof Character && $source->status === EntryStatus::DRAFT,
                409, 'Decide this character review in the moderation workbench first.');

            $impact = $this->preview($source, $target);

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

            $target->aliases = $impact['aliases'];
            $target->save();
            $source->delete();
            AdminConfigChangeLog::record('cosplay', 'merged', ['catalog' => $source->getTable(), 'impact' => $impact]);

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
