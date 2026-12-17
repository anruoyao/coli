<?php

namespace App\Traits\Http\Controllers\Api\User\Story;

use App\Enums\Story\StoryStatus;
use App\Models\StoryFrame;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

trait InteractsWithDraftStoryFrame
{
    private ?StoryFrame $draftStoryFrame = null;

    private function withLockedStoryDraft(callable $action, bool $initialize = false)
    {
        // Serialize only story edits, including storage operations, across tabs and devices.
        $lock = Cache::lock('story-editor:' . me()->id, 600);
        if (! $lock->get()) {
            return $this->responseError(['message' => __('api/error.story_editor_busy')], 409);
        }

        try {
            $story = me()->story()->first();
            if (! $story && $initialize) {
                $story = me()->story()->create(['story_uuid' => Str::uuid()]);
            }

            $this->draftStoryFrame = $story?->frames()->where('status', StoryStatus::DRAFT)->oldest('id')->first();
            if (! $this->draftStoryFrame && $initialize) {
                $this->draftStoryFrame = $story->frames()->create(['status' => StoryStatus::DRAFT, 'meta' => []]);
            }

            return $action();
        } finally {
            $lock->release();
        }
    }

    private function storyMediaChanged()
    {
        return $this->responseError([
            'message' => __('api/error.story_media_changed'),
            'reason' => 'story_media_changed',
        ], 409);
    }
}
