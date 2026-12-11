<?php

namespace App\Models\Traits\Cosplay;

use App\Enums\Cosplay\EntryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait HasEntryIdentity
{
    public static function bootHasEntryIdentity(): void
    {
        static::saving(function ($entry) {
            if (! $entry->exists || $entry->isDirty('slug')) {
                $base = Str::limit(Str::slug($entry->slug ?: $entry->name), 200, '');
                $base = rtrim($base, '-') ?: 'entry';
                $slug = $base;
                $suffix = 2;

                while (static::withTrashed()->where('slug', $slug)->whereKeyNot($entry->id ?? 0)->exists()) {
                    $slug = $base.'-'.$suffix++;
                }

                $entry->slug = $slug;
            }

            $entry->aliases = collect($entry->aliases ?? [])
                ->map(fn (string $alias) => trim($alias))->filter(fn (string $alias) => $alias !== '')
                ->unique()->values()->all();
        });

        $invalidate = function ($entry) {
            $keys = array_unique(array_filter([$entry->slug, $entry->getRawOriginal('slug')]));
            foreach ($keys as $slug) {
                $key = static::detailCacheKey($slug);
                DB::afterCommit(fn () => Cache::forget($key));
            }
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public static function detailCacheKey(string $slug): string
    {
        return 'cosplay:'.(new static())->getTable().':detail:'.$slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', EntryStatus::ACTIVE);
    }

    public function scopeFeaturedFirst(Builder $query): Builder
    {
        return $query->orderByRaw('featured_order IS NULL')->orderBy('featured_order');
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if ($search === null || trim($search) === '') {
            return $query;
        }

        $search = trim($search);
        $term = '%'.$search.'%';

        return $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', $term)->orWhere('slug', 'like', $term)
                ->orWhereRaw("JSON_SEARCH(aliases, 'one', ?) IS NOT NULL", [$term]);
        });
    }
}
