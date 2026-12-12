<?php

namespace App\Models;

use App\Database\Configs\Table;
use App\Enums\Collection\CollectionStatus;
use App\Enums\Collection\CollectionVisibility;
use App\Enums\Creator\MembershipStatus;
use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaType;
use App\Enums\Media\MediaVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Collection extends Model
{
    use HasFactory, SoftDeletes;

    public $table = Table::COLLECTIONS;

    protected $fillable = [
        'user_id', 'title', 'description', 'cover_media_id', 'visibility', 'status', 'settings',
        'seo_title', 'seo_description', 'seo_keywords',
    ];

    protected $attributes = [
        'status' => 'draft',
        'visibility' => 'private',
        'posts_count' => 0,
        'followers_count' => 0,
    ];

    protected $casts = [
        'visibility' => CollectionVisibility::class,
        'status' => CollectionStatus::class,
        'published_at' => 'datetime',
        'settings' => 'array',
        'posts_count' => 'integer',
        'followers_count' => 'integer',
        'is_following' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Collection $collection) {
            $collection->slug ??= $collection->generateSlug();
        });

        static::saving(function (Collection $collection) {
            if ($collection->isDirty('status') && $collection->status === CollectionStatus::PUBLISHED) {
                $collection->published_at = now();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediaable', 'mediaable_type', 'mediaable_id', 'id');
    }

    public function cover(): BelongsTo
    {
        $cover = $this->belongsTo(Media::class, 'cover_media_id');
        $cover->getQuery()->where(function (Builder $query) {
            $query->whereIn('media.id', static::coverMediaQuery()->select('media.id'))
                ->orWhere('media.mediaable_type', $this->getMorphClass());
        })->where('media.type', MediaType::IMAGE)
            ->where('media.status', MediaStatus::PROCESSED)
            ->where('media.visibility', MediaVisibility::VISIBLE);

        return $cover;
    }

    public static function coverMediaQuery(): Builder
    {
        return Media::query()->where('mediaable_type', (new Post())->getMorphClass())
            ->where('type', MediaType::IMAGE)->where('status', MediaStatus::PROCESSED)
            ->where('visibility', MediaVisibility::VISIBLE)
            ->whereHas('post', fn (Builder $post) => $post->active()->excludeAds());
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, Table::COLLECTION_POST)
            ->using(CollectionPost::class)->withPivot('id', 'position', 'note')->withTimestamps()
            ->orderByPivot('position')->orderByPivot('id');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, Table::COLLECTION_FOLLOWERS)
            ->using(CollectionFollower::class)->withPivot('id')->withTimestamps();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', CollectionStatus::PUBLISHED);
    }

    public function scopeFollowedBy(Builder $query, User $user): Builder
    {
        return $query->whereHas('followers', fn (Builder $followers) => $followers->whereKey($user->id));
    }

    public function scopeVisibleTo(Builder $query, ?User $viewer, bool $direct = false): Builder
    {
        if (! $viewer) {
            return $query->published()
                ->whereHas('owner', fn (Builder $owner) => $owner->active())
                ->where('visibility', CollectionVisibility::PUBLIC);
        }

        $visibility = [CollectionVisibility::PUBLIC];
        if ($direct) {
            $visibility[] = CollectionVisibility::UNLISTED;
        }

        return $query->where(function (Builder $query) use ($viewer, $visibility) {
            $query->where('user_id', $viewer->id)
                ->orWhere(function (Builder $query) use ($viewer, $visibility) {
                    $query->published()->whereHas('owner', fn (Builder $owner) => $owner->active())
                        ->whereNotIn('user_id', Block::where('blocker_id', $viewer->id)->select('blocked_id'))
                        ->whereNotIn('user_id', Block::where('blocked_id', $viewer->id)->select('blocker_id'))
                        ->where(function (Builder $query) use ($viewer, $visibility) {
                            $query->whereIn('visibility', $visibility)
                                ->orWhere(function (Builder $query) use ($viewer) {
                                    $query->where('visibility', CollectionVisibility::PAID)
                                        ->followedBy($viewer);
                                })
                                ->orWhere(function (Builder $query) use ($viewer) {
                                    $query->where('visibility', CollectionVisibility::MEMBERS_ONLY)
                                        ->whereExists(function ($membership) use ($viewer) {
                                            $membership->selectRaw('1')->from('memberships')
                                                ->whereColumn('memberships.creator_id', 'collections.user_id')
                                                ->where('memberships.user_id', $viewer->id)
                                                ->whereIn('memberships.status', [MembershipStatus::ACTIVE->value, MembershipStatus::CANCELED->value])
                                                ->where('memberships.current_period_end', '>', now());
                                        });
                                });
                        });
                });
        });
    }

    public function scopeWithSummary(Builder $query, ?User $viewer): Builder
    {
        $viewerId = $viewer ? $viewer->id : 0;

        return $query->with(['owner', 'cover'])->withExists([
            'followers as is_following' => fn (Builder $followers) => $followers->whereKey($viewerId),
        ]);
    }

    public function syncPostsCount(): void
    {
        $this->posts_count = CollectionPost::where('collection_id', $this->id)->count();
        $this->save();
    }

    public function syncFollowersCount(): void
    {
        $this->followers_count = CollectionFollower::where('collection_id', $this->id)->count();
        $this->save();
    }

    private function generateSlug(): string
    {
        $base = Str::limit(Str::slug($this->title), 200, '');
        $base = $base === '' ? 'collection' : rtrim($base, '-');
        $slug = $base;

        while ($slug === 'feed' || static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(8));
        }

        return $slug;
    }
}
