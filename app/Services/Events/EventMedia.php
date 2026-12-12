<?php

namespace App\Services\Events;

use App\Enums\Media\MediaType;
use App\Enums\Post\ContentRating;
use App\Models\Collection;
use App\Models\Media;
use App\Services\Collection\CollectionPosts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventMedia
{
    public static function publicPosts(Builder $query): Builder
    {
        return app(CollectionPosts::class)->visibleTo($query, null)
            ->where('content_rating', ContentRating::GENERAL);
    }

    public static function coverQuery(): Builder
    {
        return Collection::coverMediaQuery()->whereHas('post', fn (Builder $post) => self::publicPosts($post));
    }

    public static function cover(BelongsTo $relation): BelongsTo
    {
        $relation->getQuery()->whereIn('media.id', self::coverQuery()->select('media.id'));

        return $relation;
    }

    public static function imageUrl(?Media $media): ?string
    {
        return $media?->thumbnail_url ?? ($media?->type === MediaType::IMAGE ? $media->source_url : null);
    }
}
