<?php

namespace App\Enums\Tag;

enum TagStatus: string
{
    case ACTIVE = 'active';
    case BANNED = 'banned';
}
