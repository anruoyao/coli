<?php

namespace App\Enums\Compliance;

enum DmcaStatus: string
{
    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';
    case TAKEDOWN = 'takedown';
    case RESTORED = 'restored';
}
