<?php

namespace App\Enums\Post;

enum PostLicense: string
{
    case ALL_RIGHTS_RESERVED = 'all_rights_reserved';
    case CC_BY = 'cc_by';
    case CC_BY_NC = 'cc_by_nc';

    public function label(): string
    {
        return match ($this) {
            self::ALL_RIGHTS_RESERVED => 'All rights reserved',
            self::CC_BY => 'CC BY',
            self::CC_BY_NC => 'CC BY-NC',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ALL_RIGHTS_RESERVED => 'All rights reserved. Ask the creator before reuse.',
            self::CC_BY => 'Reuse and adapt with attribution.',
            self::CC_BY_NC => 'Reuse and adapt for non-commercial purposes with attribution.',
        };
    }
}
