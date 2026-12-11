<?php

namespace App\Enums\Collection;

enum CollectionStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case ARCHIVED = 'archived';
}
