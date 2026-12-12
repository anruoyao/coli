<?php

namespace App\Models;

use App\Enums\Pin\PinType;
use Closure;
use App\Services\Tag\TagService;
use App\Events\User\Tag\TaggedPostPublished;
use Illuminate\Support\Facades\DB;
use App\Http\Middleware\EnsureAgeVerified;
use Illuminate\Http\Request;
use App\Enums\Post\PostType;
use App\Enums\Post\ContentRating;
use App\Enums\Post\PostStatus;
use App\Database\Configs\Table;
use App\Models\Traits\View\Viewable;
use App\Models\Traits\Base\BaseModel;
use Illuminate\Database\Eloquent\Model;
use App\Support\Casts\ModelTimestampCast;
use App\Models\Traits\Base\SupportsHashIds;
use App\Models\Traits\Bookmark\Bookmarkable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Traits\Text\InteractsWithText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Traits\Pagination\SupportsManualPagination;

class Post extends Model
{
    use HasFactory,
        Viewable,
        SupportsManualPagination,
        BaseModel,
        SupportsHashIds,
        Bookmarkable,
        InteractsWithText;

    public $table = Table::POSTS;

    public $guarded = [];

    protected $casts = [
        'type' => PostType::class,
        'status' => PostStatus::class,
        'content_rating' => ContentRating::class,
        'is_sensitive' => 'boolean',
        'edited' => 'boolean',
        'profile_pinned' => 'boolean',
        'profile_pinned_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
        'shot_metadata' => 'array',
        'global_pinned' => 'boolean',
        'is_ai_generated' => 'boolean',
        'ai_generated' => 'boolean',
        'created_at' => ModelTimestampCast::class
    ];

    protected $attributes = [
        'content' => '',
        'content_rating' => 'general',
        'ai_generated' => false
    ];

    protected static function booted(): void
    {
        static::saving(function (Post $post) {
            if ($post->isDirty(['content', 'status']) && app(TagService::class)->isCountedPost($post)) {
                app(TagService::class)->extractNames((string) $post->content);
            }

            if ($post->isDirty('content_rating') && ($post->exists || $post->content_rating !== ContentRating::GENERAL)) {
                $post->is_sensitive = $post->content_rating->isSensitive();
            } elseif ($post->isDirty('is_sensitive') && ! $post->isNsfw()) {
                $post->content_rating = $post->is_sensitive ? ContentRating::SENSITIVE : ContentRating::GENERAL;
            }

            if ($post->isDirty('ai_generated') && ($post->exists || ! $post->isDirty('is_ai_generated'))) {
                $post->is_ai_generated = (bool) $post->ai_generated;
            } elseif ($post->isDirty('is_ai_generated')) {
                $post->ai_generated = (bool) $post->is_ai_generated;
            }

            if ($post->status !== PostStatus::ACTIVE || $post->is_sensitive) {
                $post->profile_pinned = false;
                $post->profile_pinned_at = null;
            }
        });

        static::created(function (Post $post) {
            app(TagService::class)->syncPost($post);
            if ($post->status === PostStatus::ACTIVE && ! $post->ad_id) {
                TaggedPostPublished::dispatch($post->id);
            }
        });

        static::deleting(fn (Post $post) => app(TagService::class)->detachPost($post));

        static::updated(function (Post $post) {
            if ($post->wasChanged(['content', 'status', 'ad_id'])) {
                app(TagService::class)->syncPost($post);
                if ($post->status === PostStatus::ACTIVE && ! $post->ad_id && $post->wasChanged('status')
                    && in_array($post->getRawOriginal('status'), ['draft', 'scheduled', 'processing_video'], true)) {
                    TaggedPostPublished::dispatch($post->id);
                }
            }
            if ($post->wasChanged('content') || ($post->wasChanged('status') && $post->status !== PostStatus::ACTIVE)) {
                PostTranslation::where('post_id', $post->id)->delete();
            }
        });
    }

    public function save(array $options = [])
    {
        return DB::transaction(fn () => parent::save($options));
    }

    public function delete()
    {
        return DB::transaction(fn () => parent::delete());
    }

    public function scopeActive($query)
    {
        return $query->where('status', PostStatus::ACTIVE);
    }

    public function scopeActiveById($query, $id)
    {
        return $query->active()->where('id', $id);
    }

    public function scopeVisibleContent($query, Request $request)
    {
        $viewer = $request->user() ?? $request->user('sanctum');

        return $query
            ->when(! EnsureAgeVerified::isVerified($request), fn ($posts) => $posts->withoutNsfw())
            ->when($viewer?->privacySettings?->show_sensitive_content === false,
                fn ($posts) => $posts->where('content_rating', ContentRating::GENERAL));
    }

    public function scopeWithoutNsfw($query)
    {
        return $query->where('content_rating', '!=', ContentRating::NSFW);
    }

    public function scopeFilterContent($query, array $filters)
    {
        return $query
            ->when(isset($filters['rating']), fn ($posts) => $posts->where('content_rating', $filters['rating']))
            ->when(isset($filters['ai_generated']), fn ($posts) => $posts->where('ai_generated', filter_var($filters['ai_generated'], FILTER_VALIDATE_BOOLEAN)));
    }

    public function isNsfw(): bool
    {
        return $this->content_rating === ContentRating::NSFW;
    }

    public function scopeExcludeSelf($query)
    {
        return $query->where('user_id', '!=', me()->id);
    }

    public function scopeTimelineFormatPosts($query)
    {
        return $query->active()->with(['user', 'collections' => static::visibleCollectionSummaries(request()->user() ?? request()->user('sanctum')), 'tags' => fn ($tags) => $tags->active(), 'reactions', 'quotedPost.tags' => fn ($tags) => $tags->active(), 'linkSnapshot', 'ad.media', 'comments' => function($query) {
            $query->with('user:id,avatar')->limit(3);
        }]);
    }

    // 原生广告影子帖：与源广告的关联（媒体渲染取 ad.media，帖子自身不建 media 行）
    public function ad()
    {
        return $this->belongsTo(Ad::class, 'ad_id', 'id');
    }

    public function scopeExcludeAds($query)
    {
        return $query->whereNull('ad_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function linkSnapshot()
    {
        return $this->morphOne(LinkSnapshot::class, 'linkable', 'linkable_type', 'linkable_id', 'id');
    }

    public function quotingPost()
    {
        return $this->hasOne(Post::class, 'quote_post_id', 'id');
    }

    public function quotedPost()
    {
        return $this->belongsTo(Post::class, 'quote_post_id', 'id')->where('status', PostStatus::ACTIVE);
    }

    public function reports()
    {
        return $this->morphMany(Report::class, 'reportable', 'reportable_type', 'reportable_id', 'id');
    }

    public function pins()
    {
        return $this->morphMany(Pin::class, 'pinnable', 'pinnable_type', 'pinnable_id', 'id');
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediaable', 'mediaable_type', 'mediaable_id', 'id')
            ->orderBy('order')->orderBy('id')->chaperone('mediaable');
    }

    public function poll()
    {
        return $this->hasOne(PostPoll::class, 'post_id', 'id');
    }

    public function reactions()
    {
        return $this->morphMany(Reaction::class, 'reactable', 'reactable_type', 'reactable_id', 'id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, Table::POST_TAG)->using(PostTag::class)->withTimestamps();
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class, Table::COLLECTION_POST)
            ->using(CollectionPost::class)->withPivot('id', 'position', 'note')->withTimestamps();
    }

    public static function visibleCollectionSummaries(?User $viewer): Closure
    {
        return fn (BelongsToMany $collections) => $collections->visibleTo($viewer)
            ->select('collections.id', 'collections.title', 'collections.slug', 'collections.visibility')
            ->orderBy('collections.id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'post_id', 'id');
    }

    public function getUrlAttribute()
    {
        return url("publication/{$this->hashid}");
    }

    public function isPinnedGlobal()
    {
        return $this->pins()->where('type', PinType::GLOBAL)->exists();
    }
}
