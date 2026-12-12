<?php

namespace App\Enums\Creator;

enum MembershipStatus: string
{
    case ACTIVE = 'active';
    case CANCELED = 'canceled';
    case EXPIRED = 'expired';
}
