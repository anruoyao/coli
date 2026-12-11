<?php

namespace App\Enums\Cosplay;

enum EntryStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case DRAFT = 'draft';
}
