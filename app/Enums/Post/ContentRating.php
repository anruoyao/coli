<?php

namespace App\Enums\Post;

enum ContentRating: string
{
    case GENERAL = 'general';
    case SENSITIVE = 'sensitive';
    case NSFW = 'nsfw';

    public function isSensitive(): bool
    {
        return $this !== self::GENERAL;
    }
}
