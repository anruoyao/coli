<?php

namespace App\Actions\Cosplay;

use App\Models\Character;
use App\Models\Post;
use App\Models\Series;
use Illuminate\Validation\ValidationException;

class SaveCosplayWork
{
    // The caller holds the post lock and owns the transaction.
    public function execute(Post $post, ?array $data): void
    {
        if ($data === null) {
            $post->cosplayWork()->delete();
            return;
        }

        $work = $post->cosplayWork()->lockForUpdate()->firstOrNew();
        if (array_key_exists('character_id', $data) || array_key_exists('series_id', $data)) {
            $data = $this->resolveEntries($data, $work->character_id, $work->series_id);
        }

        $work->fill($data)->save();
    }

    private function resolveEntries(array $data, ?int $currentCharacterId, ?int $currentSeriesId): array
    {
        $characterChanged = array_key_exists('character_id', $data);
        $characterId = $characterChanged ? $data['character_id'] : $currentCharacterId;
        $character = $characterId === null ? null : Character::query()
            ->when($characterChanged, fn ($query) => $query->active())
            ->sharedLock()->find($characterId);

        if ($characterChanged && $characterId !== null && ! $character) {
            throw ValidationException::withMessages(['cosplay.character_id' => 'The selected character is unavailable.']);
        }

        $seriesId = array_key_exists('series_id', $data)
            ? ($data['series_id'] ?? $character?->series_id)
            : ($character?->series_id ?? $currentSeriesId);
        if ($character?->series_id !== null && (int) $seriesId !== $character->series_id) {
            throw ValidationException::withMessages(['cosplay.series_id' => 'The selected character belongs to a different series.']);
        }

        if ($seriesId !== null && ! Series::active()->sharedLock()->find($seriesId)) {
            throw ValidationException::withMessages(['cosplay.series_id' => 'The selected series is unavailable.']);
        }

        $data['series_id'] = $seriesId;

        return $data;
    }
}
