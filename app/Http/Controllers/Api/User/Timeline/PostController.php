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

namespace App\Http\Controllers\Api\User\Timeline;

use App\Actions\Collection\SyncPostCollections;
use App\Actions\Post\DeletePostAction;
use App\Enums\Post\PostStatus;
use App\Enums\Post\ContentRating;
use App\Events\User\Timeline\PostCreatedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Timeline\PublishPostRequest;
use App\Http\Requests\User\Timeline\UpdatePostRequest;
use App\Http\Resources\User\Morph\LinkSnapshotResource;
use App\Http\Resources\User\Timeline\Editor\DraftPostResource;
use App\Http\Resources\User\Timeline\QuoteResource;
use App\Http\Resources\User\Timeline\ReactionCollection;
use App\Http\Resources\User\Timeline\TimelineResource;
use App\Jobs\User\Translation\PreparePostTranslations;
use App\Models\Post;
use App\Notifications\User\Post\PostReactedNotification;
use App\Services\Censor\PostPublicationGuard;
use App\Services\Notification\NotificationBatcher;
use App\Services\Reaction\ReactionService;
use App\Services\Analytics\CreatorAnalyticsRecorder;
use App\Services\Text\LinkPreviewService;
use App\Traits\Http\Api\SupportsApiResponses;
use App\Traits\Http\Controllers\Api\User\Timeline\InteractsWithDraftPost;
use App\Traits\Http\Controllers\Api\User\Timeline\ValidatesPollData;
use App\Traits\Http\Controllers\Api\User\Timeline\ValidatesPostData;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PostController extends Controller
{
    use SupportsApiResponses,
        AuthorizesRequests,
        InteractsWithDraftPost,
        ValidatesPollData,
        ValidatesPostData;
    
    public function createPost(PublishPostRequest $request, SyncPostCollections $collections, PostPublicationGuard $publicationGuard)
    {
        $finalPost = $this->savePostTransaction(function () use ($request, $collections, $publicationGuard) {
            $this->initializePostAndValidateData($request);

            $decision = $publicationGuard->inspect($this->publicationTexts($request), 'api_create');
            if ($decision->blocked) {
                $this->throwContentPublicationBlocked();
            }

            $this->defineAndSetPostStatus();

            if ($this->draftPost->content) {
                $this->draftPost->text_language = $this->draftPost->getContentLanguage();
            }

            $quotedPostId = $request->integer('quoted_post_id', null);
            $quotedPost = $quotedPostId ? Post::activeById($quotedPostId)->visibleContent($request)->first() : null;
            if ($quotedPost) {
                $this->draftPost->quote_post_id = $quotedPost->id;
                $this->draftPost->is_quoting = true;
                $quotedPost->increment('quotes_count');
            }

            $postMarks = $request->array('marks', []);
            $rating = $request->input('content_rating', $postMarks['content_rating'] ?? null);
            if ($rating === null && ! empty($postMarks['is_sensitive'])) {
                $rating = ContentRating::SENSITIVE->value;
            }
            if ($rating !== null) {
                $this->draftPost->content_rating = $rating;
                $this->draftPost->is_sensitive = $rating !== ContentRating::GENERAL->value;
            }

            if ($request->has('license')) {
                $this->draftPost->license = $request->input('license');
            }

            if ($request->has('shot_metadata')) {
                $this->draftPost->shot_metadata = $this->cleanShotMetadata($request->input('shot_metadata'));
            }

            if ($request->has('ai_generated') || array_key_exists('is_ai_generated', $postMarks)) {
                $aiGenerated = $request->has('ai_generated')
                    ? $request->boolean('ai_generated')
                    : (bool) $postMarks['is_ai_generated'];
                $this->draftPost->ai_generated = $aiGenerated;
                $this->draftPost->is_ai_generated = $aiGenerated;
            }

            $this->draftPost->save();

            $post = $this->draftPost->refresh();
            if ($request->has('collections')) {
                $collections->execute($request->user(), $post, $request->validated('collections'));
            }

            if ($post->status === PostStatus::ACTIVE) {
                $post->user->increment('publications_count');
            }

            return $post;
        });

        if ($finalPost->status !== PostStatus::SCHEDULED) {
            event(new PostCreatedEvent($finalPost));
        }

        return $this->responseSuccess([
            'data' => TimelineResource::make($finalPost->load(['tags' => fn ($tags) => $tags->active(),
                'collections' => Post::visibleCollectionSummaries($request->user()),
            ])),
        ]);
    }

    public function updatePost(UpdatePostRequest $request, Post $post, SyncPostCollections $collections, PostPublicationGuard $publicationGuard)
    {
        $data = $request->validated();
        $post = $this->savePostTransaction(function () use ($request, $data, $post, $collections, $publicationGuard) {
            $post = Post::whereIn('status', [PostStatus::DRAFT, PostStatus::ACTIVE, PostStatus::PROCESSING_VIDEO, PostStatus::SCHEDULED])
                ->lockForUpdate()->findOrFail($post->id);
            $this->authorize('update', $post);

            if (array_key_exists('content', $data)) {
                $this->validatePostData($post, ['content' => $data['content']]);
                $post->content = normalize_nls($data['content'] ?? '');
                if ($post->isDirty('content')) {
                    $post->text_language = $post->content ? $post->getContentLanguage() : '';
                    $post->edited = true;
                }
            }

            if (array_key_exists('content_rating', $data)) {
                $post->content_rating = $data['content_rating'];
                $post->is_sensitive = $data['content_rating'] !== ContentRating::GENERAL->value;
            }

            if (array_key_exists('ai_generated', $data)) {
                $post->ai_generated = (bool) $data['ai_generated'];
                $post->is_ai_generated = (bool) $data['ai_generated'];
            }

            if (array_key_exists('license', $data)) {
                $post->license = $data['license'];
            }

            if (array_key_exists('shot_metadata', $data)) {
                $post->shot_metadata = $this->cleanShotMetadata($data['shot_metadata']);
            }

            if (array_key_exists('scheduled_at', $data)) {
                $post->scheduled_at = $data['scheduled_at'] ? Carbon::parse($data['scheduled_at']) : null;

                if ($post->scheduled_at?->isFuture()) {
                    $post->status = PostStatus::SCHEDULED;
                    $post->published_at = null;
                } elseif ($post->status === PostStatus::SCHEDULED) {
                    $post->status = PostStatus::DRAFT;
                    $post->published_at = null;
                }
            }

            if (in_array($post->status, [PostStatus::ACTIVE, PostStatus::SCHEDULED], true)) {
                $decision = $publicationGuard->inspectPost($post, 'api_update');
                if ($decision->blocked) {
                    $this->throwContentPublicationBlocked();
                }
            }

            if ($post->isDirty()) {
                $post->save();
            }

            if (array_key_exists('collections', $data)) {
                $collections->execute($request->user(), $post, $data['collections']);
            }

            return $post;
        });

        if ($post->wasChanged('content')) {
            if ($post->status === PostStatus::ACTIVE) {
                PreparePostTranslations::dispatch($post->id)->afterCommit();
            }
        }

        return $this->responseSuccess(['data' => TimelineResource::make($post->load(['tags' => fn ($tags) => $tags->active(),
                'collections' => Post::visibleCollectionSummaries($request->user()),
            ]))]);
    }

    private function savePostTransaction(callable $save): Post
    {
        try {
            return DB::transaction($save, 3);
        } catch (ValidationException $exception) {
            if ($exception->response) {
                throw $exception;
            }

            $exception->response = $this->responseValidationError([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ]);

            throw $exception;
        }
    }

    /** @return array<int, string> */
    private function publicationTexts(Request $request): array
    {
        $texts = [(string) ($this->draftPost->content ?? '')];

        $pollOptions = $request->input('poll_options', []);
        if (is_array($pollOptions)) {
            foreach ($pollOptions as $choice) {
                if (is_array($choice) && is_string($choice['choice_text'] ?? null)) {
                    $texts[] = $choice['choice_text'];
                }
            }
        }

        return $texts;
    }

    private function throwContentPublicationBlocked(): never
    {
        $message = __('api/editor.forbidden_word_blocked');
        $exception = ValidationException::withMessages(['content' => [$message]]);
        $exception->response = $this->responseValidationError([
            'message' => $message,
            'errors' => ['content' => [$message]],
        ]);

        throw $exception;
    }

    public function bookmarkPost(Request $request)
    {
        $postId = $request->integer('id');

        $postData = Post::activeById($postId)->first();

        if($postData) {
            $bookmarkedStatus = $postData->isBookmarkedBy(me()->id);

            if($bookmarkedStatus) {
                $postData->removeBookmark(me()->id);
            }
            else {
                $postData->addBookmark(me()->id);
            }

            return $this->responseSuccess([
                'data' => [
                    'bookmarked' => (! $bookmarkedStatus)
                ]
            ]);
        }
        else {
            return $this->responseResourceNotFoundError('Post', $postId);
        }
    }

    public function getDraftPost(Request $request)
    {
        $this->fetchOrInitializeDraftPost();

        $quotedPostId = $request->integer('quoted_post_id', null);

        $responseData = [
            'data' => [
                'draft' => null
            ]
        ];

        if ($this->draftPost->exists) {
            $responseData['data']['draft'] = DraftPostResource::make($this->draftPost);
        }

        if($quotedPostId) {
            $quotedPost = Post::activeById($quotedPostId)->visibleContent($request)->with('user')->first();

            if($quotedPost) {
                $responseData['data']['quoted_post'] = QuoteResource::make($quotedPost);
            }
        }

        return $this->responseSuccess($responseData);
    }

    private function defineAndSetPostStatus()
    {
        $scheduledAt = request()->input('scheduled_at');

        if ($scheduledAt) {
            $this->draftPost->status = PostStatus::SCHEDULED;
            $this->draftPost->scheduled_at = Carbon::parse($scheduledAt);
            $this->draftPost->published_at = null;

            return;
        }

        $this->draftPost->status = ($this->draftPost->type->isVideo() || $this->draftPost->type->isAudio())
            ? PostStatus::PROCESSING_VIDEO
            : PostStatus::ACTIVE;
        $this->draftPost->scheduled_at = null;
        $this->draftPost->published_at = now();
    }

    private function cleanShotMetadata(?array $metadata): ?array
    {
        if ($metadata === null) {
            return null;
        }

        return collect($metadata)->only([
            'camera', 'lens', 'iso', 'aperture', 'shutter', 'focal_length', 'location'
        ])->filter(fn ($value) => $value !== null && $value !== '')->all() ?: null;
    }

    private function initializePostAndValidateData(Request $request)
    {
        $this->draftPost = null;
        $this->fetchOrInitializeDraftPost();
        if ($this->draftPost->exists) {
            $this->draftPost = Post::where('status', PostStatus::DRAFT)
                ->lockForUpdate()->findOrFail($this->draftPost->id);
        }

        $this->validatePostData($this->draftPost, [
            'content' => $request->get('content', null)
        ]);

        if($request->filled('content')) {
            $this->draftPost->content = normalize_nls($request->get('content', ''));
        }

        if($this->draftPost->type->isPoll()) {
            $this->validatePollData([
                'poll_options' => $request->get('poll_options', [])
            ]);

            if(! $this->draftPost->exists) {
                $this->draftPost->save();
            }

            $this->draftPost->poll->update([
                'choices' => $request->get('poll_options')
            ]);
        }
    }

    public function deletePost(Request $request)
    {
        $postId = $request->integer('id');

        $postData = Post::findOrFail($postId);

        $this->authorize('delete', $postData);

        $deletedPosts = (new DeletePostAction($postData))->execute();
        DeletePostAction::decrementPublicationCounts($deletedPosts);

        return $this->responseSuccess([
            'data' => null
        ]);
    }

    public function recordShare(Request $request, CreatorAnalyticsRecorder $analytics)
    {
        $data = $request->validate(['post_id' => ['required', 'integer', 'min:1']]);
        $post = Post::activeById($data['post_id'])->firstOrFail();
        if ($post->user_id !== $request->user()->id) {
            $analytics->recordPost($post, 'share', $request->user()->id);
            $post->increment('shares_count');
        }

        return $this->responseSuccess(['data' => null]);
    }

    public function addReaction(Request $request, ReactionService $reactionService, CreatorAnalyticsRecorder $analytics)
    {
        $request->validate([
            'post_id' => ['required', 'integer'],
            'unified_id' => ['required', 'string', 'min:4', 'max:32']
        ]);

        $reactionUnifiedId = $request->get('unified_id');
        $postId = $request->get('post_id');

        try {
            $postData = Post::activeById($postId)->firstOrFail();
            $oldReaction = $postData->reactions()
                ->whereJsonContains('users', me()->id)
                ->first();

            $isReactionAdded = $reactionService
                ->setUserId(me()->id)
                ->setReactable($postData)
                ->setUnifiable(strtolower($reactionUnifiedId))
                ->handleReaction();
                
            if ($isReactionAdded && strtolower($reactionUnifiedId) === '2764-fe0f' && ! $postData->is_owner) {
                $analytics->recordPost($postData, 'like', me()->id);
            }

            if (! $postData->is_owner) {
                if ($isReactionAdded) {
                    if ($oldReaction && $oldReaction->unified_id !== strtolower($reactionUnifiedId)) {
                        NotificationBatcher::revokeSocial(
                            $postData->user,
                            me()->id,
                            'post',
                            $postData->id,
                            ['post.reacted']
                        );
                    }

                    // 聚合缓冲：进入 1h Digest 邮件
                    NotificationBatcher::add(
                        $postData->user_id,
                        me()->id,
                        'post',
                        $postData->id,
                        'post.reacted',
                        ['reaction' => strtolower($reactionUnifiedId)]
                    );

                    $postData->user->notify(new PostReactedNotification($postData, strtolower($reactionUnifiedId)));
                }
                else {
                    // 取消点赞：从聚合缓冲与 App 未读通知中实时撤回
                    NotificationBatcher::revokeSocial(
                        $postData->user,
                        me()->id,
                        'post',
                        $postData->id,
                        ['post.reacted']
                    );
                }
            }

            return $this->responseSuccess([
                'data' => ReactionCollection::make($postData->reactions)
            ]);
        }
        
        catch (Exception $e) {
            return $this->responseError([
                'message' => $e->getMessage(),
                'errors' => [
                    $e->getMessage()
                ]
            ]);
        }
    }

    public function previewLink(Request $request)
    {
        $request->validate([
            'url' => ['required', 'string', 'url', 'regex:/^https?:\\/\\//i']
        ]);

        $this->fetchOrInitializeDraftPost();

        $this->draftPost->linkSnapshot()->delete();

        $url = $request->get('url');

        $linkPreviewService = app(LinkPreviewService::class);

        $linkPreview = $linkPreviewService->previewLink($url);

        // Save the draft post first to ensure it has an ID
        $this->draftPost->content = $url;
        $this->draftPost->save();

        $linkSnapshotData = $this->draftPost->linkSnapshot()->create([
            'title' => Str::limit($linkPreview['title'], 250),
            'description' => Str::limit($linkPreview['description'], 250),
            'url' => Str::limit($linkPreview['url'], 250),
            'metadata' => [
                'is_fallback' => isset($linkPreview['is_fallback']) ? $linkPreview['is_fallback'] : false,
                'preview_image_base64' => $linkPreview['preview_image_base64']
            ]
        ]);
        
        return $this->responseSuccess([
            'data' => LinkSnapshotResource::make($linkSnapshotData)
        ]);
    }

    public function deleteLinkSnapshot()
    {
        $this->fetchOrInitializeDraftPost();

        $this->draftPost->linkSnapshot()->delete();

        $this->draftPost->content = '';
        $this->draftPost->save();

        return $this->responseSuccess([
            'data' => null
        ]);
    }
}
