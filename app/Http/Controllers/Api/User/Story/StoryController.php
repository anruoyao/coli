<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers\Api\User\Story;

use App\Actions\Story\DeleteStoryFrameAction;
use App\Database\Configs\Table;
use App\Enums\Media\MediaStatus;
use App\Enums\Story\StoryStatus;
use App\Events\User\Story\StoryCreatedEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\User\Story\FeedCollection;
use App\Http\Resources\User\Story\StoryCollection;
use App\Http\Resources\User\Story\StoryResource;
use App\Http\Resources\User\Story\ViewCollection;
use App\Models\Story;
use App\Models\StoryFrame;
use App\Rules\X\XRule;
use App\Traits\Http\Api\SupportsApiResponses;
use App\Traits\Http\Controllers\Api\User\Story\InteractsWithDraftStoryFrame;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StoryController extends Controller
{
    use InteractsWithDraftStoryFrame,
        AuthorizesRequests,
        SupportsApiResponses;

    public function getStories(Request $request, string $storyId)
    {
        if(Str::isUuid($storyId)) {
            $storyData = Story::active()->where('story_uuid', $storyId)->withRelations()->first();

            if($storyData) {
                $otherRelevantStories = Story::active()->whereNot('story_uuid', $storyId)->withRelations()->get();
                $stories = $otherRelevantStories->prepend($storyData);

                return $this->responseSuccess([
                    'data' => StoryCollection::make($stories)
                ]);
            }
        }

        return $this->responseResourceNotFoundError('Story', $storyId);
    }

    public function getFeed(Request $request)
    {
        $storiesFeed = Story::active()->with([
            'user:id,avatar,first_name,last_name',
            'frames.views'
        ])->whereNotIn('user_id', function($query) {
            $query->select('blocked_id')->from(Table::BLOCKS)->where('blocker_id', me()->id);
        })->whereNotIn('user_id', function($query) {
            $query->select('blocker_id')->from(Table::BLOCKS)->where('blocked_id', me()->id);
        })->latest('updated_at')->get();

        if($storiesFeed->isNotEmpty()) {
            return $this->responseSuccess([
                'data' => FeedCollection::make($storiesFeed)
            ]);
        }

        return $this->responseNotFoundError();
    }

    public function create(Request $request)
    {
        $request->validate([
            'media_id' => ['sometimes', 'integer', 'min:1'],
            'content' => ['nullable', 'string', XRule::join('max', config('story.validation.content.max'))]
        ]);

        return $this->withLockedStoryDraft(fn () => $this->publishDraft($request));
    }

    private function publishDraft(Request $request)
    {
        $media = $this->draftStoryFrame?->media()->limit(2)->get();

        if ($media && $media->count() > 1) {
            return $this->responseValidationError(['message' => __('api/error.story_media_replace_required')]);
        }

        $storyMedia = $media?->first();
        if (! $storyMedia && ! $request->has('media_id')) {
            return $this->responseError([
                'message' => __('api/error.story_media_required'),
                'errors' => [
                    'media' => [
                        __('api/error.story_media_required')
                    ]
                ]
            ]);
        }

        if (! $storyMedia || (int) $storyMedia->id !== $request->integer('media_id')) {
            return $this->storyMediaChanged();
        }

        $isVideo = $this->draftStoryFrame->type->isVideo();
        $sourceDisk = in_array($storyMedia->status, [MediaStatus::PROCESSING, MediaStatus::UNPROCESSED], true)
            ? 'local'
            : $storyMedia->disk;

        if (empty($storyMedia->source_path) || ! Storage::disk($sourceDisk)->fileExists($storyMedia->source_path)
            || (($isVideo || $storyMedia->thumbnail_path) && (empty($storyMedia->thumbnail_path)
                || empty($storyMedia->thumbnail_disk)
                || ! Storage::disk($storyMedia->thumbnail_disk)->fileExists($storyMedia->thumbnail_path)))) {
            return $this->responseValidationError(['message' => __('api/error.story_media_unavailable')]);
        }

        $updateData = [
            'content' => e($request->string('content')),
            'status' => $isVideo ? StoryStatus::PROCESSING : StoryStatus::ACTIVE,
            'expires_at' => now()->addHours(24)
        ];

        if(! $isVideo) {
            $updateData['duration_seconds'] = config('story.image_clip_size');
        }

        $this->draftStoryFrame->update($updateData);

        event(new StoryCreatedEvent($this->draftStoryFrame));

        if(empty($isVideo)) {
            $myStory = me()->story()->withRelations()->first();

            return $this->responseSuccess([
                'data' => StoryResource::make($myStory)
            ]);
        }

        return $this->responseSuccess([
            'data' => null
        ]);
    }

    public function recordView(Request $request)
    {
        $storyFrameId = $request->integer('frame_id');

        if(is_positive($storyFrameId)) {
            $frameData = StoryFrame::active()->where('id', $storyFrameId)->first();

            if($frameData) {
                $isSeen = $frameData->views()->where('user_id', me()->id)->exists();

                if(empty($isSeen)) {
                    $frameData->views()->create([
                        'user_id' => me()->id,
                        'viewed_at' => now()
                    ]);

                    $frameData->increment('views_count');
                }

                return $this->responseSuccess([
                   'data' => null
                ]);
            }
        }

        return $this->responseResourceNotFoundError('StoryFrame', $storyFrameId);
    }

    public function deleteStory(Request $request)
    {
        $storyFrameId = $request->integer('frame_id');

        if(is_positive($storyFrameId)) {
            $frameData = StoryFrame::where('id', $storyFrameId)->with('story')->first();

            try {
                $this->authorize('delete', $frameData);

                if($frameData) {
                    (new DeleteStoryFrameAction($frameData))->execute();
                }

                return $this->responseSuccess([
                    'data' => null
                ]);
            } catch (Throwable $th) {
                return $this->responseResourceNotFoundError('StoryFrame', $storyFrameId);
            }
        }

        return $this->responseResourceNotFoundError('StoryFrame', $storyFrameId);
    }

    public function getStoryViews(Request $request, $frameId)
    {
        if(is_positive($frameId)) {
            $frameData = StoryFrame::active()->where('id', $frameId)->first();

            if($frameData) {
                $frameViews = $frameData->views()->withUser()->get();

                return $this->responseSuccess([
                   'data' => ViewCollection::make($frameViews)
                ]);
            }
        }

        return $this->responseResourceNotFoundError('StoryFrame', $frameId);
    }
}
