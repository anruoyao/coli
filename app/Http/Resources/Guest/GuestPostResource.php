<?php

namespace App\Http\Resources\Guest;

use App\Http\Resources\User\Collection\CollectionReferenceResource;
use App\Support\Num;
use Illuminate\Http\Request;
use App\Http\Resources\User\TagResource;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 访客版帖子：结构与登录态 TimelineResource 对齐（前端组件可复用），
 * 但去除所有身份相关字段——permissions 全 false、不输出 activity；
 * 内容可见性边界由查询层保证。
 */
class GuestPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // 原生广告影子帖：媒体渲染取源广告素材，附加 CTA 信息（访客可看、不可互动）
        $isAdPost = ! empty($this->ad_id);

        $data = [
            'id' => $this->id,
            'content' => e($this->content),
            'type' => $this->type,
            'text_language' => $this->text_language,
            'hash_id' => $this->hash_id,
            'content_rating' => $this->content_rating?->value ?? 'general',
            'ai_generated' => (bool) ($this->ai_generated ?? $this->is_ai_generated),
            'is_ad' => $isAdPost,
            'collections' => CollectionReferenceResource::collection($this->relationLoaded('collections') ? $this->collections : []),
            'relations' => [
                'tags' => TagResource::collection($this->whenLoaded('tags')),
                'user' => GuestUserPreviewResource::make($this->user),
                'reactions' => GuestReactionSummary::map($this->reactions),
                'comments' => $this->previewComments(),
            ],
            'views_count' => [
                'raw' => $this->views_count,
                'formatted' => Num::abbreviate($this->views_count),
            ],
            'comments_count' => [
                'raw' => $this->comments_count,
                'formatted' => Num::abbreviate($this->comments_count),
            ],
            'date' => [
                'iso' => $this->created_at?->getIso(),
                'time_ago' => $this->created_at?->getTimeAgo(),
                'timestamp' => $this->created_at?->getTimestamp(),
            ],
            'meta' => [
                'profile_pinned' => $this->profile_pinned,
                'profile_pinned_at' => $this->profile_pinned_at?->toIso8601String(),
                'permissions' => [
                    'can_pin' => false,
                    'can_like' => false,
                    'can_comment' => false,
                    'can_edit' => false,
                    'can_delete' => false,
                    'can_report' => false,
                ],
                'is_translatable' => $this->isContentTranslatable(),
                'is_quoting' => $this->is_quoting,
                'is_sensitive' => false,
                'content_rating' => $this->content_rating?->value ?? 'general',
                'ai_generated' => (bool) ($this->ai_generated ?? $this->is_ai_generated),
                'is_ai_generated' => (bool) ($this->ai_generated ?? $this->is_ai_generated),
                'ai_badge_visible' => (bool) config('content.ai_generated.show_badge', true),
            ],
        ];

        // 广告帖自身不建 media 行，素材来自源广告（ad.media 由注入服务预加载）
        $mediaItems = $isAdPost ? $this->ad?->media : $this->media;

        if ($this->type->isMedia() && $mediaItems) {
            $data['relations']['media'] = $mediaItems->map(function ($item) {
                return GuestMediaResource::make($item);
            })->values();
        } elseif ($this->type->isPoll()) {
            $data['relations']['poll'] = GuestPollResource::make($this->poll);
        }

        if ($isAdPost) {
            $data['ad'] = [
                'cta_text' => $this->ad?->cta_text,
                'target_url' => $this->ad?->target_url,
            ];
        }

        if ($this->quotedPost) {
            $data['relations']['quoted_post'] = GuestQuoteResource::make($this->quotedPost);
        }

        if ($this->linkSnapshot) {
            $data['relations']['link_snapshot'] = [
                'id' => $this->linkSnapshot->id,
                'title' => $this->linkSnapshot->title,
                'description' => $this->linkSnapshot->description,
                'url' => $this->linkSnapshot->url,
                'metadata' => $this->linkSnapshot->metadata,
            ];
        }

        return $data;
    }

    private function previewComments(): array
    {
        return $this->comments->unique('user.id')->map(function ($item) {
            return [
                'id' => $item->id,
                'user' => [
                    'avatar_url' => $item->user->avatar_url,
                ],
            ];
        })->values()->toArray();
    }
}
