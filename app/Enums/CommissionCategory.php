<?php

namespace App\Enums;

class CommissionCategory
{
    public const GROUPS = [
        'photography' => ['约拍', '摄影', 'photography', 'photoshoot'],
        'styling' => ['妆造', '化妆', '造型', 'styling', 'makeup'],
        'editing' => ['后期', '修图', 'editing', 'retouching', 'post-production'],
        'props' => ['道具', 'props'],
        'venue' => ['场地', '棚拍', 'venue', 'studio'],
        'other' => ['其他', 'other'],
    ];

    public static function group(?string $category): string
    {
        $category = mb_strtolower(trim($category ?? ''));
        foreach (self::GROUPS as $group => $values) {
            if (in_array($category, $values, true)) {
                return $group;
            }
        }

        return 'other';
    }
}
