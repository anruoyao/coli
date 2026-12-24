<?php

namespace App\Models;

use App\Enums\CensorLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Censor extends Model
{
    public const SCOPE_POSTS = 'posts';

    public const SCOPE_REPORTS = 'reports';

    public const SCOPE_ALL = 'all';

    public const SCOPES = [self::SCOPE_POSTS, self::SCOPE_REPORTS, self::SCOPE_ALL];

    public $timestamps = false;

    protected $fillable = [
        'word',
        'level',
        'scope',
        'is_active',
    ];

    protected $casts = [
        'level' => CensorLevel::class,
        'is_active' => 'boolean',
    ];

    public function scopeBanned(Builder $query): Builder
    {
        return $query->where('level', CensorLevel::BANNED);
    }

    public function scopeReplaced(Builder $query): Builder
    {
        return $query->where('level', CensorLevel::REPLACED);
    }

    public function scopeWarning(Builder $query): Builder
    {
        return $query->where('level', CensorLevel::WARNING);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInScope(Builder $query, string $scope): Builder
    {
        return $query->where('scope', $scope);
    }

    public function scopeForPosts(Builder $query): Builder
    {
        return $query->whereIn('scope', [self::SCOPE_POSTS, self::SCOPE_ALL]);
    }

    public function scopeForReports(Builder $query): Builder
    {
        return $query->whereIn('scope', [self::SCOPE_REPORTS, self::SCOPE_ALL]);
    }
}
