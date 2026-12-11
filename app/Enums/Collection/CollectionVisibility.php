<?php

namespace App\Enums\Collection;

enum CollectionVisibility: string
{
    case PUBLIC = 'public';
    case UNLISTED = 'unlisted';
    case PRIVATE = 'private';
    case PAID = 'paid';
}
