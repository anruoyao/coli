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

namespace App\Http\Resources\User\Timeline;

use App\Http\Resources\User\Collection\CollectionReferenceResource;
use App\Support\Num;
use App\Http\Middleware\EnsureAgeVerified;
use App\Services\Filesystem\Base64Image\Base64ImageService;
use Intervention\Image\Exceptions\DecoderException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Http\Resources\User\Media\MediaResource;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\User\Timeline\PollResource;
use App\Http\Resources\User\Timeline\QuoteResource;
use App\Http\Resources\User\User\UserPreviewResource;
use App\Http\Resources\User\TagResource;
use App\Http\Resources\User\Morph\LinkSnapshotResource;
use App\Http\Resources\User\Timeline\ReactionCollection;
use App\Enums\Post\PostLicense;

class TimelineResource extends JsonResource
{
    public function toArray(Request $request):array
    {
        $ageLocked = $this->isNsfw() && ! EnsureAgeVerified::isVerified($request);
        $viewer = $request->user() ?? $request->user('sanctum');
        $isOwner = $viewer?->id === $this->user_id;
        $gate = Gate::forUser($viewer);

        // 原生广告影子帖：媒体渲染取源广告素材，附加 CTA 信息
        $isAdPost = ! empty($this->ad_id);

        $apiData = [
            'id' => $this->id,
            'content' => $ageLocked ? '' : e($this->content),
            'type' => $this->type,
            'text_language' => $this->text_language,
            'hash_id' => $this->hash_id,
            'content_rating' => $this->content_rating?->value ?? 'general',
            'status' => $this->status?->value,
            'license' => $this->license,
            'license_label' => $this->license ? PostLicense::tryFrom($this->license)?->label() : null,
            'license_description' => $this->license ? PostLicense::tryFrom($this->license)?->description() : null,
            'shot_metadata' => $this->shot_metadata,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'published_at' => $this->published_at?->toIso8601String(),
            'ai_generated' => (bool) ($this->ai_generated ?? $this->is_ai_generated),
            'is_ad' => $isAdPost,
            'collections' => CollectionReferenceResource::collection($this->relationLoaded('collections') ? $this->collections : []),
            'relations' => [
                'tags' => TagResource::collection($this->whenLoaded('tags')),
                'user' => UserPreviewResource::make($this->user),
                'reactions' => ReactionCollection::make($this->reactions),
                'comments' => $ageLocked ? [] : $this->getPreviewComments()
            ],
            'views_count' => [
                'raw' => $this->views_count,
                'formatted' => Num::abbreviate($this->views_count)
            ],
            'comments_count' => [
                'raw' => $this->comments_count,
                'formatted' => Num::abbreviate($this->comments_count)
            ],
            'date' => [
                'iso' => $this->created_at->getIso(),
                'time_ago' => $this->created_at->getTimeAgo(),
                'timestamp' => $this->created_at->getTimestamp()
            ],
            'meta' => [
                'profile_pinned' => $this->profile_pinned,
                'profile_pinned_at' => $this->profile_pinned_at?->toIso8601String(),
                'permissions' => [
                    'can_pin' => $gate->allows('pin', $this->resource)
                        && $this->status === \App\Enums\Post\PostStatus::ACTIVE
                        && (! $this->is_sensitive || $this->profile_pinned),
                    'can_like' => true,
                    'can_comment' => true,
                    'can_edit' => $gate->allows('update', $this->resource),
                    'can_delete' => $gate->allows('delete', $this->resource),
                    'can_report' => $viewer !== null && ! $isOwner
                ],
                'activity' => [
                    'bookmarked' => $viewer ? $this->isBookmarkedBy($viewer->id) : false
                ],
                'is_translatable' => ! $ageLocked && $this->isContentTranslatable(),
                'is_quoting' => $this->is_quoting,
                'is_sensitive' => $this->is_sensitive,
                'content_rating' => $this->content_rating?->value ?? 'general',
                'ai_generated' => (bool) ($this->ai_generated ?? $this->is_ai_generated),
                'is_ai_generated' => (bool) ($this->ai_generated ?? $this->is_ai_generated),
                'age_locked' => $ageLocked,
                'age_gate_url' => $ageLocked ? route('age-gate', ['redirect' => '/publication/'.$this->hash_id], false) : null,
                'ai_badge_visible' => (bool) config('content.ai_generated.show_badge', true)
            ],
        ];

        // 广告帖自身不建 media 行，素材来自源广告（ad.media 随 timelineFormatPosts 预加载）
        $mediaItems = $isAdPost ? $this->ad?->media : $this->media;

        if ($ageLocked && $this->type->isMedia()) {
            $apiData['relations']['media'] = [];
            $apiData['meta']['blurred_preview'] = $this->blurredPreview($mediaItems?->first()?->lqip_base64);
        } elseif($this->type->isMedia() && $mediaItems) {
            $apiData['relations']['media'] = $mediaItems->map(function($item) {
                return MediaResource::make($item);
            })->values();
        }

        else if(! $ageLocked && $this->type->isPoll()) {
            $apiData['relations']['poll'] = PollResource::make($this->poll);
        }

        if($isAdPost) {
            $apiData['ad'] = [
                'cta_text' => $this->ad?->cta_text,
                'target_url' => $this->ad?->target_url
            ];
        }

        if (! $ageLocked && $this->quotedPost && (! $this->quotedPost->isNsfw() || EnsureAgeVerified::isVerified($request))) {
            $apiData['relations']['quoted_post'] = QuoteResource::make($this->quotedPost);
        }

        if (! $ageLocked && $this->linkSnapshot) {
            $apiData['relations']['link_snapshot'] = LinkSnapshotResource::make($this->linkSnapshot);
        }
        

        return $apiData;
    }

    private function blurredPreview(?string $image): ?string
    {
        if (! $image || ! str_starts_with($image, 'data:image/webp;base64,')) {
            return null;
        }

        try {
            return (new Base64ImageService())->load($image)->setScaleWidth(12)->setBlurRadius(8)->getBase64();
        } catch (DecoderException) {
            return null;
        }
    }

    private function getPreviewComments(): array
    {
        return $this->comments->unique('user.id')->map(function($item) {
            return [
                'id' => $item->id,
                'user' => [
                    'avatar_url' => $item->user->avatar_url
                ]
            ];  
        })->toArray();
    }
}
